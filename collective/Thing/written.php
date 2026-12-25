<?php
namespace Collective;

/**
 * Finds the thing that somebody means: "25", "#25", "Rose #25", "@ada", the address of a page, or a title.
 *
 *     $rose = make('photo', ['title' => 'A rare rose']);
 *     Thing::written("#$rose->id")->title  →  'A rare rose'
 *     Thing::written('a rare rose')->id === $rose->id  →  true
 *     Thing::written('@ada')->title  →  'Ada'
 *     Thing::written('no such thing')  →  null
 */
return function (string $text, array $kinds = []): ?Thing {
    $text = trim($text);
    if ($text === '') { return null; }
    if (preg_match('/^(?:.*\s)?#?(\d+)$/su', $text, $match)) { return Thing::get((int) $match[1]); }
    if (preg_match('@^(?:https?://[^/]+)?/\S+$@', $text)) { return Thing::at($text); }
    if (preg_match('/^@([\w.-]+(?:@[\w.-]+)?)$/u', $text, $match)) { return Thing::called('person', $match[1]) ?? Thing::called('space', $match[1]); }
    if (preg_match('/^[\w.-]+$/u', $text)) { foreach (array_intersect(['person', 'space'], $kinds ?: ['person', 'space']) as $kind) { if ($thing = Thing::called($kind, $text)) { return $thing; } } }
    $row = Db::row('SELECT * FROM {thing} WHERE title = ? AND state = \'public\'' . ($kinds ? ' AND kind IN (' . Db::marks($kinds) . ')' : '') . ' ORDER BY id LIMIT 1', array_merge([mb_substr($text, 0, 250)], array_values($kinds)));
    return $row ? Thing::from($row) : null;
};
