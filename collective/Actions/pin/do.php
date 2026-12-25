<?php
namespace Collective;

/**
 * Pins a thing at the top of the page of its author or its space, or lets it go again.
 *
 *     $post = make('post', [], ada());
 *     Action::run('pin', $post, [], ada()); Action::run('pin', $post, [], ada());
 *     $post->pinned  →  null
 */
return function (Thing $thing, array $values): void {
    $thing->pinned = match ($values['state'] ?? '') { 'on' => true, 'off' => null, default => $thing->pinned ? null : true };
};
