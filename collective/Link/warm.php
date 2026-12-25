<?php
namespace Collective;

/**
 * Reads all connections between somebody and many things at once, in both directions, and remembers them for this request.
 *
 *     $post = make('post'); Link::add(ben()->id, 'likes', $post->id, '👍');
 *     Link::warm(ben()->id, [$post->id, ada()->id]);
 *     [Link::value(ben()->id, 'likes', $post->id), Link::value(ben()->id, 'saves', $post->id)]  →  ['👍', null]
 *     Link::remove(ben()->id, 'likes', $post->id);
 *     Link::value(ben()->id, 'likes', $post->id)  →  null
 */
return function (int $person, array $things): void {
    if (! $person || ! $things) { return; }
    foreach ($things as $id) { Link::known($person, $id, []); Link::known($id, $person, []); }
    $marks = Db::marks($things);
    foreach (Db::all("SELECT source, relation, target, value FROM {link} WHERE source = ? AND target IN ($marks)", [$person, ...$things]) as $row) { Link::learn((int) $row['source'], $row['relation'], (int) $row['target'], (string) $row['value']); }
    foreach (Db::all("SELECT source, relation, target, value FROM {link} WHERE target = ? AND source IN ($marks)", [$person, ...$things]) as $row) { Link::learn((int) $row['source'], $row['relation'], (int) $row['target'], (string) $row['value']); }
};
