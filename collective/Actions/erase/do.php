<?php
namespace Collective;

/**
 * Removes an idea and everything that belongs to it.
 *
 *     $post = make('post', ['state' => 'deleted'], ada()); $id = $post->id;
 *     Action::run('erase', $post, [], ada())->done  →  [$id]
 *     Idea::get($id)  →  null
 */
return function (Idea $idea, array $values, Person $person, Outcome $outcome): void {
    $outcome->go = '/' . $idea->word()->address;
    $idea->erase();
};
