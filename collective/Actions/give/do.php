<?php
namespace Collective;

/**
 * Gives an idea another author.
 *
 *     $post = make('post', [], ada()); Action::run('give', $post, ['person' => '@ben'], ada());
 *     $post->person === ben()->id  →  true
 */
return function (Idea $idea, array $values): void {
    $idea->person = (int) $values['person'];
};
