<?php
/**
 * Stores content objects in the database.
 *
 * Each object is one row of the table "content", with all its custom attributes in one JSON column, so
 * that loading needs a single query. A copy of each attribute in "content_attribute" makes it possible
 * to search and sort by them, and "content_search" holds the words for the search box.
 */
final class Collective_Content {

    /** One-letter names for the types, to keep the JSON small. */
    const TYPES = array(XN_Attribute::STRING => 's', XN_Attribute::NUMBER => 'n', XN_Attribute::DATE => 'd', XN_Attribute::BOOLEAN => 'b');
    /** Values up to this length can be indexed as they are. */
    const KEY_LENGTH = 191;

    /**
     * Returns the ID by which the application knows the object in a row of the table.
     *
     * The letter matters: PHP turns array keys such as "25" into integers, which array_merge(), array_slice() and others
     * renumber, but the application keeps many objects in arrays that are keyed by their IDs.
     */
    public static function toId($number): string {
        return "c$number";
    }

    /** Returns the number of the row that belongs to an ID, or 0 if it is not one. */
    public static function toNumber($id): int {
        return is_scalar($id) && preg_match('/^c?([1-9]\d{0,17})$/D', (string) $id, $match) ? (int) $match[1] : 0;
    }

    /**
     * Loads objects by ID.
     *
     * @return array  the objects that exist, in the order of the IDs
     */
    public static function load(array $ids): array {
        $numbers = array();
        foreach ($ids as $id) {
            $number = self::toNumber($id);
            if ($number) { $numbers[$number] = $number; }
        }
        $found = array();
        foreach (array_chunk($numbers, 500) as $chunk) {
            foreach (Collective_Db::all('SELECT * FROM {content} WHERE id IN (' . Collective_Db::marks($chunk) . ')', $chunk) as $row) { $found[$row['id']] = XN_Content::_fromRow($row); }
        }
        $objects = array();
        foreach ($numbers as $number) {
            if (isset($found[$number])) { $objects[] = $found[$number]; }
        }
        return $objects;
    }

    /**
     * Stores a new object, or the changes to an existing one.
     *
     * Only attributes that this request changed are written, so that two members who, for example,
     * comment on and rate the same photo at the same moment do not undo each other's change.
     */
    public static function save(XN_Content $content): void {
        $row = Collective_Db::transaction(static function () use ($content) {
            $now = time();
            $id = self::toNumber($content->id);
            $row = array(
                    'type' => $content->type, 'title' => $content->title, 'title_key' => self::key((string) $content->title),
                    'description' => $content->description, 'contributor' => (string) $content->contributorName,
                    'is_private' => (int) $content->isPrivate, 'updated' => $now, 'file_token' => $content->_file()['token'] ?? '');
            if (! $id) {
                $values = $content->my->_all();
                $row['created'] = $content->_created() ?? $now;
                $row['attributes'] = self::encode($values, $content->_file());
                $row['id'] = Collective_Db::insert('content', $row);
                self::writeAttributes($row['id'], $values, array(), true);
            } else {
                $stored = Collective_Db::row('SELECT attributes, created, file_token, revision FROM {content} WHERE id = ?' . (Collective_Db::isMysql() ? ' FOR UPDATE' : ''), array($id));
                if (! $stored) { throw new XN_Exception("Object $id ({$content->type}) no longer exists"); }
                list($values) = self::decode($stored['attributes']);
                $current = $content->my->_all();
                $changed = $removed = array();
                foreach ($content->my->_changes() as $name) {
                    if (isset($current[$name])) { $changed[$name] = $values[$name] = $current[$name]; }
                    elseif (isset($values[$name])) { $removed[] = $name; unset($values[$name]); }
                }
                $row['attributes'] = self::encode($values, $content->_file());
                $row['revision'] = $stored['revision'] + 1;
                Collective_Db::update('content', $row, array('id' => $id));
                self::writeAttributes($id, $changed, $removed, false);
                if ($stored['file_token'] !== '' && $stored['file_token'] !== $row['file_token']) { Collective_Files::delete($stored['file_token']); }
                $row['id'] = $id;
                $row['created'] = $stored['created'];
            }
            return $row;
        });
        $content->_restore($row);
        Collective_Search::index($content);
    }

    /**
     * Marks all objects as private, or the objects of some types as public.
     *
     * @param array $types  types that become public
     * @param array $exceptions  attributes that keep an object private: array(name => values)
     */
    public static function setPrivacy(bool $isPrivate, array $types, array $exceptions): void {
        if ($isPrivate) {
            Collective_Db::exec('UPDATE {content} SET is_private = 1 WHERE is_private = 0');
            return;
        }
        $conditions = $parameters = array();
        foreach ($exceptions as $name => $values) {
            $conditions[] = '(name = ? AND text_key IN (' . Collective_Db::marks($values) . '))';
            array_push($parameters, $name, ...$values);
        }
        Collective_Db::exec('UPDATE {content} SET is_private = 0 WHERE is_private = 1 AND type IN (' . Collective_Db::marks($types) . ')'
                . ($conditions ? ' AND id NOT IN (SELECT content_id FROM {content_attribute} WHERE ' . implode(' OR ', $conditions) . ')' : ''), array_merge($types, $parameters));
    }

    /** Deletes objects together with their tags and files. */
    public static function delete(array $ids): void {
        $ids = array_values(array_filter(array_map(array(self::class, 'toNumber'), $ids)));
        foreach (array_chunk($ids, 200) as $chunk) {
            $marks = Collective_Db::marks($chunk);
            $tokens = Collective_Db::column("SELECT file_token FROM {content} WHERE id IN ($marks) AND file_token <> ''", $chunk);
            Collective_Db::transaction(static function () use ($chunk, $marks) {
                foreach (array('content_attribute', 'content_search', 'content_tag') as $table) { Collective_Db::exec("DELETE FROM {{$table}} WHERE content_id IN ($marks)", $chunk); }
                Collective_Db::exec("DELETE FROM {content} WHERE id IN ($marks)", $chunk);
            });
            foreach ($tokens as $token) { Collective_Files::delete($token); }
        }
    }

    /** Returns the form of a text that is indexed: the text itself, or its beginning and a checksum if it is too long. */
    public static function key(string $text): string {
        return mb_strlen($text) <= self::KEY_LENGTH ? $text : mb_substr($text, 0, 150) . '#' . sha1($text);
    }

    private static function writeAttributes($id, array $changed, array $removed, bool $isNew): void {
        if (! $isNew) {
            $names = array_merge(array_map('strval', array_keys($changed)), array_map('strval', $removed));
            foreach (array_chunk($names, 200) as $chunk) {
                Collective_Db::exec('DELETE FROM {content_attribute} WHERE content_id = ? AND name IN (' . Collective_Db::marks($chunk) . ')', array_merge(array((int) $id), $chunk));
            }
        }
        foreach (array_chunk($changed, 100, true) as $chunk) {
            $parameters = array();
            foreach ($chunk as $name => list($type, $value)) {
                $text = is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;
                array_push($parameters, (int) $id, mb_substr((string) $name, 0, 96), self::key($text), self::number($type, $value), mb_strlen($text) > self::KEY_LENGTH ? $text : null);
            }
            Collective_Db::exec('INSERT INTO {content_attribute} (content_id, name, text_key, number, long_text) VALUES '
                    . implode(', ', array_fill(0, count($chunk), '(?, ?, ?, ?, ?)')), $parameters);
        }
    }

    /** Returns the number by which an attribute is compared and sorted, or null if it is not one. */
    private static function number(string $type, $value) {
        if ($type === XN_Attribute::DATE) { return XN_Attribute::toTime($value); }
        if (is_bool($value)) { return (int) $value; }
        if (is_int($value) || is_float($value)) { return is_finite($value) && abs($value) < 1e17 ? $value : null; }
        return is_string($value) && strlen($value) < 18 && is_numeric($value) && is_finite((float) $value) ? $value + 0 : null;
    }

    /** Turns attributes and file details into JSON. */
    public static function encode(array $values, ?array $file): string {
        $data = array();
        foreach ($values as $name => list($type, $value)) { $data[$name] = array(self::TYPES[$type] ?? 's', $value); }
        if ($file) { $data['@file'] = $file; }
        return json_encode((object) $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
    }

    /** @return array  array(attributes, file details or null) */
    public static function decode(?string $json): array {
        static $types = null;
        if ($types === null) { $types = array_flip(self::TYPES); }
        $data = json_decode((string) $json, true) ?: array();
        $file = $data['@file'] ?? null;
        unset($data['@file']);
        foreach ($data as $name => $entry) { $data[$name] = array($types[$entry[0]] ?? XN_Attribute::STRING, $entry[1]); }
        return array($data, $file);
    }
}
