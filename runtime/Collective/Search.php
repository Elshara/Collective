<?php
/**
 * Keeps the words of each object for the search box, and understands what visitors type into it.
 */
final class Collective_Search {

    /** Words that MySQL does not index, so requiring them would find nothing. */
    const IGNORED = array('a', 'about', 'an', 'are', 'as', 'at', 'be', 'by', 'com', 'de', 'en', 'for', 'from', 'how', 'i', 'in', 'is', 'it', 'la', 'of', 'on', 'or',
            'that', 'the', 'this', 'to', 'und', 'was', 'what', 'when', 'where', 'who', 'will', 'with', 'www');
    /** MySQL ignores shorter words unless the host has changed its settings. */
    const SHORTEST = 3;
    const LONGEST_BODY = 200000;

    /** Writes the words of an object to the index, or removes it if its type is not searchable. */
    public static function index(XN_Content $content): void {
        $fields = self::fields(XN_Shape::definition($content->type));
        if (! $fields) { return; }
        $texts = array();
        foreach ($fields as $name) {
            if ($name === 'author') { $texts[] = (string) $content->contributorName; continue; }
            $value = strncmp($name, 'my.', 3) === 0 ? $content->my->raw(substr($name, 3)) : $content->$name;
            if (is_string($value) && $value !== '') { $texts[] = Collective_Text::fromHtml($value); }
        }
        $tags = Collective_Db::column('SELECT DISTINCT name FROM {content_tag} WHERE content_id = ?', array(Collective_Content::toNumber($content->id)));
        $body = mb_substr(implode("\n", array_unique(array_merge($texts, $tags))), 0, self::LONGEST_BODY);
        Collective_Db::upsert('content_search', array('content_id' => Collective_Content::toNumber($content->id), 'type' => $content->type, 'body' => $body), array('content_id'));
    }

    /** Names of the attributes whose words are searchable; empty if the type is not searchable at all. */
    public static function fields(?array $definition): array {
        if (! $definition || ! $definition['searchable']) { return array(); }
        $fields = array('title');
        foreach ($definition['attributes'] as $name => list(, $indexing)) {
            if (($indexing === 'text' || $indexing === 'fulltext') && $name !== 'my.mozzle') { $fields[] = $name; }
        }
        return array_values(array_unique($fields));
    }

    /** Lists all objects of a type anew, in portions, so that it neither runs out of memory nor of time. */
    public static function reindex(string $type): void {
        if (! self::fields(XN_Shape::definition($type))) {
            Collective_Db::exec('DELETE FROM {content_search} WHERE type = ?', array($type));
            return;
        }
        $last = 0;
        $end = microtime(true) + 8;
        do {
            $rows = Collective_Db::all('SELECT * FROM {content} WHERE type = ? AND id > ? ORDER BY id LIMIT 100', array($type, $last));
            foreach ($rows as $row) {
                self::index(XN_Content::_fromRow($row));
                $last = (int) $row['id'];
            }
        } while (count($rows) === 100 && microtime(true) < $end);
        if (count($rows) === 100) { Collective_Settings::set("reindex.$type", $last); } // cron.php continues from here
    }

    /** Continues what reindex() had no time for. */
    public static function continueReindexing(float $end): void {
        foreach (Collective_Settings::startingWith('reindex.') as $type => $last) {
            while (microtime(true) < $end) {
                $rows = Collective_Db::all('SELECT * FROM {content} WHERE type = ? AND id > ? ORDER BY id LIMIT 100', array($type, (int) $last));
                foreach ($rows as $row) { self::index(XN_Content::_fromRow($row)); $last = (int) $row['id']; }
                Collective_Settings::set("reindex.$type", count($rows) === 100 ? $last : null);
                if (count($rows) < 100) { break; }
            }
        }
    }

    public static function reindexObject(int $id): void {
        foreach (Collective_Content::load(array($id)) as $content) { self::index($content); }
    }

    /**
     * Splits a search into what the full-text index can find and what has to be looked for in each text.
     *
     * @return array  array(expressions such as +garden*, other pieces of text). All of them must be found.
     */
    public static function parse(string $text): array {
        $text = mb_substr(trim(preg_replace('/\s+/u', ' ', $text) ?? ''), 0, 200);
        preg_match_all('/"([^"]+)"|[\p{L}\p{N}_\']+/u', $text, $matches, PREG_SET_ORDER);
        $expressions = $others = $ignored = array();
        foreach (array_slice($matches, 0, 10) as $match) {
            $word = $match[1] ?? $match[0];
            if (isset($match[1])) { $others[] = $word; continue; }
            // Chinese, Japanese and Thai are written without spaces, so the index does not know their words
            if (preg_match('/[\p{Han}\p{Hiragana}\p{Katakana}\p{Thai}\p{Lao}\p{Khmer}\p{Myanmar}]/u', $word)) { $others[] = $word; continue; }
            $word = trim($word, "'_");
            if (in_array(mb_strtolower($word), self::IGNORED, true)) { $ignored[] = $word; continue; }
            if (mb_strlen($word) < self::SHORTEST || strpos($word, "'") !== false) { if ($word !== '') { $others[] = $word; } continue; }
            if (Collective_Db::isMysql()) { $expressions[] = '+' . $word . '*'; } else { $others[] = $word; }
        }
        if (! $expressions && ! $others) { $others = $ignored; }
        return array($expressions, $others);
    }
}
