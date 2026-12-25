<?php
namespace Collective;

/**
 * Recommends a thing, a person or a space to everybody.
 *
 *     $post = make('post', [], ada()); Action::run('feature', $post, [], cora());
 *     $post->featured > 0  →  true
 */
return function (Thing $thing, array $values): void {
    $thing->featured = match ($values['state'] ?? '') { 'on' => time(), 'off' => null, default => $thing->featured ? null : time() };
};
