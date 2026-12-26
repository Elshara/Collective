<?php
namespace Collective;

/**
 * Takes BBCode apart: texts are strings, codes are objects with name, value, has (attributes) and in (contents). A code
 * without an end is text.
 *
 *     $tree = Markup::codes('a [b]c [u]d[/b] [size="20px"]e[/size][kbd title="T"]f[/kbd]');
 *     [$tree[0], $tree[1]->name, $tree[1]->in, $tree[3]->value, $tree[4]->has]  →  ['a ', 'b', ['c ', '[u]', 'd'], '20px', ['title' => 'T']]
 *     Markup::codes('[code][b]x[/b][/code]')[0]->in  →  ['[b]x[/b]']
 */
return function (string $text): array {
    $all = (object) ['name' => '', 'source' => '', 'value' => '', 'has' => [], 'in' => []];
    $open = [$all];
    $single = ['hr', 'br', '*'];
    $drop = static function (int $from) use (&$open) {
        // Codes that have no end become text again
        while (count($open) > $from) { $lost = array_pop($open); $in = end($open); array_pop($in->in); array_push($in->in, $lost->source, ...$lost->in); }
    };
    $length = strlen($text);
    for ($at = 0; $at < $length;) {
        if (! preg_match('/\[(?:(\/)([a-z][\w-]*)|(\*)|([a-z][\w-]*)(?:=("[^"\n]*"|\'[^\'\n]*\'|&quot;.*?&quot;|[^\]\n]*)|((?:\s+[\w:-]+(?:=(?:"[^"]*"|\'[^\']*\'|[^\s\]"\']+))?)+))?\s*)\]/i', $text, $match, PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL, $at)) { end($open)->in[] = substr($text, $at); break; }
        [$source, $start] = $match[0];
        if ($start > $at) { end($open)->in[] = substr($text, $at, $start - $at); }
        $at = $start + strlen($source);
        if ($match[1][0] !== null) {
            $name = strtolower($match[2][0]);
            for ($i = count($open) - 1; $i > 0; $i--) { if ($open[$i]->name === $name) { break; } }
            if ($i > 0) { $drop($i + 1); array_pop($open); } elseif (! in_array($name, ['*', 'li'], true)) { end($open)->in[] = $source; }
            continue;
        }
        $name = strtolower($match[3][0] ?? $match[4][0]);
        $has = [];
        if (($match[6][0] ?? null) !== null) { preg_match_all('/([\w:-]+)(?:=(?:"([^"]*)"|\'([^\']*)\'|([^\s\]"\']+)))?/', $match[6][0], $pairs, PREG_SET_ORDER); foreach ($pairs as $pair) { $has[strtolower($pair[1])] = html_entity_decode($pair[4] ?? $pair[3] ?? $pair[2] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8') ?: ($pair[2] ?? ''); } }
        $node = (object) ['name' => $name, 'source' => $source, 'value' => trim((string) ($match[5][0] ?? ''), " \"'"), 'has' => $has, 'in' => []];
        end($open)->in[] = $node;
        if (in_array($name, $single, true) || $has && Elements::find($name)?->isEmpty) { continue; }
        // What is between these is taken as it is
        if (! $has && (in_array($name, ['code', 'c', 'php', 'html', 'noparse', 'plain', 'math', 'img', 'email', 'youtube', 'video', 'media', 'embed', 'audio', 'style'], true) || $name === 'url' && $node->value === '')) {
            $end = stripos($text, "[/$name]", $at);
            if ($end === false) { array_pop(end($open)->in); end($open)->in[] = $source; continue; }
            $node->in = [substr($text, $at, $end - $at)];
            $at = $end + strlen($name) + 3;
            continue;
        }
        if (Elements::find($name)?->isEmpty) { continue; }
        if (count($open) < 40) { $open[] = $node; }
    }
    $drop(1);
    return $all->in;
};
