<?php
namespace Collective;

/**
 * Makes an answer an idea of its own. The answers to it stay with it.
 *
 *     $post = make('post', [], ada()); $first = Action::run('reply', $post, ['text' => 'a'], ben())->made; $second = Action::run('reply', $first, ['text' => 'b'], ada())->made;
 *     $first->detach();
 *     [$first->parent, $first->root, Idea::get($second->id)->root === $first->id, $post->replies]  →  [0, 0, true, 0]
 */
return function (Idea $idea): Idea {
    $idea->parent = $idea->root = 0;
    $idea->save();
    return $idea->recount();
};
