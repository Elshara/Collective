<?php
namespace Collective;

/**
 * Makes links between ideas that came together lead to their new pages. Links to something that did not come along lead to
 * the old address if there is one, or are taken away.
 *
 *     $import = make('import', ['format' => 'documents', 'site' => 'old.example'], ada());
 *     $b = make('article', ['title' => 'B', 'came' => $import->id, 'was' => [$import->key('b.md'), 'old.example/b']], ada());
 *     $a = make('article', ['title' => 'A', 'came' => $import->id, 'text' => '<p><a href="https://was.invalid/b.md" rel="nofollow ugc">B</a> <a href="https://old.example/b/#two">B</a> <a href="https://was.invalid/c.md">C</a> <a href="https://old.example/c">C</a></p>'], ada());
 *     $d = make('article', ['title' => 'D', 'came' => $import->id, 'was' => ['network.example/articles/7-d']], ada());
 *     $e = make('article', ['title' => 'E', 'came' => $import->id, 'text' => $import->text(['text' => '<p><a href="https://network.example/articles/7-d#two">D</a> <a href="https://network.example/people">all</a></p>'])], ada());
 *     [$import->connect(microtime(true) + 5), Idea::get($a->id)->text]  →  [true, "<p><a href=\"/articles/$b->id-b\">B</a> <a href=\"/articles/$b->id-b#two\">B</a> C <a href=\"https://old.example/c\">C</a></p>"]
 *     Idea::get($e->id)->text  →  "<p><a href=\"/articles/$d->id-d#two\">D</a> <a href=\"/people\">all</a></p>"
 */
return function (Import $import, float $end): bool {
    $site = preg_quote((string) ($import->site ?: 'was.invalid'), '~');
    while ($ids = Db::column('SELECT t.id FROM {idea_value} v JOIN {idea} t ON t.id = v.idea WHERE v.field = \'came\' AND v.number = ? AND t.id > ? AND (t.text LIKE ? OR t.text LIKE ?) ORDER BY t.id LIMIT 50', [$import->id, (int) $import->at, '%was.invalid%', "%//%$import->site%"])) {
        foreach ($ids as $id) {
            $idea = Idea::get((int) $id);
            $text = preg_replace_callback("~<a\\b([^>]*?) href=\"https?://(?:www\\.)?(was\\.invalid|$site)(/[^\"]*)?\"([^>]*)>(.*?)</a>~is", static function ($match) use ($import) {
                $address = html_entity_decode($match[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $isInside = $match[2] === 'was.invalid';
                $isOwn = $isInside && str_starts_with($address, '/~');
                $address = $isOwn ? rawurldecode(substr($address, 2)) : ($isInside ? $address : "https://$match[2]$address");
                $mark = strstr($address, '#') ?: '';
                $found = $import->earlier($isInside && ! $isOwn ? rawurldecode(ltrim(substr($address, 0, strlen($address) - strlen($mark)), '/')) : $address);
                if (! $found && ! $isOwn) { return $isInside ? $match[5] : $match[0]; }
                return '<a' . preg_replace('/ (rel|target)="[^"]*"/', '', $match[1] . ' href="' . htmlspecialchars($found ? $found->url() . $mark : Text::own($address)) . '"' . $match[4]) . ">$match[5]</a>";
            }, $idea->text);
            if ($text !== null && $text !== $idea->text) { Idea::keep($idea, 'text', $text); if ($idea->said) { Idea::keep($idea, 'said', Sentence::said($text)); } }
            $import->at = (int) $id;
        }
        if (microtime(true) > $end) { return false; }
    }
    return true;
};
