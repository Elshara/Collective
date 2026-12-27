<?php
namespace Collective;

/**
 * Writes down that something has been done.
 *
 *     $post = make('post');
 *     $id = History::add(ada(), 'edit', $post, ['title' => 'Old'], ['title' => 'New'], 'page');
 *     Db::row('SELECT action, via, was FROM {history} WHERE id = ?', [$id])  →  ['action' => 'edit', 'via' => 'page', 'was' => '{"title":"Old"}']
 */
return function (Person $person, string $action, ?Idea $idea = null, ?array $was = null, ?array $became = null, string $via = 'page'): int {
    $json = static fn (?array $values) => $values === null ? null : json_encode($values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    if (History::$together !== '') { $was['_of'] = History::$together; }
    return (int) Db::insert('history', ['person' => $person->id, 'action' => $action, 'idea' => $idea?->id ?? 0, 'place' => $idea?->place ?? 0, 'via' => mb_substr($via, 0, 20), 'happened' => time(), 'was' => $json($was), 'became' => $json($became), 'undone' => 0]);
};
