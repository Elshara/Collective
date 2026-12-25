<?php
namespace Collective;

/**
 * Gives a thing another author.
 *
 *     $post = make('post', [], ada()); Action::run('give', $post, ['person' => '@ben'], ada());
 *     $post->person === ben()->id  →  true
 */
return function (Thing $thing, array $values): void {
    $thing->person = (int) $values['person'];
};
