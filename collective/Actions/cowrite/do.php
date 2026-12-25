<?php
namespace Collective;

/**
 * Chooses the people who may change a thing together with its author.
 *
 *     $post = make('post', [], ada());
 *     Action::run('cowrite', $post, ['people' => '@ben'], ada());
 *     ben()->may('edit', $post)  →  true
 *     Action::run('cowrite', $post, ['people' => ''], ada());
 *     ben()->may('edit', $post)  →  false
 */
return function (Thing $thing, array $values): void {
    $people = array_map('intval', (array) ($values['people'] ?? []));
    foreach (Db::column('SELECT source FROM {link} WHERE target = ? AND relation = \'writes\'', [$thing->id]) as $id) { if (! in_array((int) $id, $people, true)) { Link::remove((int) $id, 'writes', $thing->id); } }
    foreach ($people as $id) { Link::add($id, 'writes', $thing->id); }
};
