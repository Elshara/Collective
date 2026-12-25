<?php
namespace Collective;

/**
 * An answer is possible if the kind has comments and nobody has closed them.
 *
 *     $post = make('post', ['locked' => true]);
 *     [Action::fits(Actions::get('reply'), $post, ben()), Action::fits(Actions::get('reply'), make('post'), ben())]  →  [false, true]
 */
return function (Thing $thing, Person $person): bool {
    $root = $thing->root ? Thing::get($thing->root) : $thing;
    return $root && $root->word()->replies && ! $root->locked;
};
