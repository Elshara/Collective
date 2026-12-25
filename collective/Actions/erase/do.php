<?php
namespace Collective;

/**
 * Removes a thing and everything that belongs to it.
 *
 *     $post = make('post', ['state' => 'deleted'], ada()); $id = $post->id;
 *     Action::run('erase', $post, [], ada())->done  →  [$id]
 *     Thing::get($id)  →  null
 */
return function (Thing $thing, array $values, Person $person, Outcome $outcome): void {
    $outcome->go = '/' . $thing->word()->address;
    $thing->erase();
};
