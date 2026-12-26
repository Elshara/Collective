<?php
namespace Collective;

/**
 * Finds the idea that somebody means: "25", "#25", "Rose #25", "@ada", the address of a page, or a title.
 *
 *     $rose = make('photo', ['title' => 'A rare rose']);
 *     Idea::written("#$rose->id")->title  →  'A rare rose'
 *     Idea::written('a rare rose')->id === $rose->id  →  true
 *     Idea::written('@ada')->title  →  'Ada'
 *     Idea::written('no such idea')  →  null
 */
return function (string $text, array $kinds = []): ?Idea {
    $text = trim($text);
    if ($text === '') { return null; }
    if (preg_match('/^(?:.*\s)?#?(\d+)$/su', $text, $match)) { return Idea::get((int) $match[1]); }
    if (preg_match('@^(?:https?://[^/]+)?/\S+$@', $text)) { return Idea::at($text); }
    if (preg_match('/^@([\w.-]+(?:@[\w.-]+)?)$/u', $text, $match)) { return Idea::called('person', $match[1]) ?? Idea::called('space', $match[1]); }
    if (preg_match('/^[\w.-]+$/u', $text)) { foreach (array_intersect(['person', 'space'], $kinds ?: ['person', 'space']) as $kind) { if ($idea = Idea::called($kind, $text)) { return $idea; } } }
    $row = Db::row('SELECT * FROM {idea} WHERE title = ? AND state = \'public\'' . ($kinds ? ' AND kind IN (' . Db::marks($kinds) . ')' : '') . ' ORDER BY id LIMIT 1', array_merge([mb_substr($text, 0, 250)], array_values($kinds)));
    return $row ? Idea::from($row) : null;
};
