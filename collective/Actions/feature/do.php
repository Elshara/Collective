<?php
namespace Collective;

/**
 * Recommends an idea, a person or a space to everybody.
 *
 *     $post = make('post', [], ada()); Action::run('feature', $post, [], cora());
 *     $post->featured > 0  →  true
 */
return function (Idea $idea, array $values): void {
    $idea->featured = match ($values['state'] ?? '') { 'on' => time(), 'off' => null, default => $idea->featured ? null : time() };
};
