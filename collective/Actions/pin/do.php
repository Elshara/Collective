<?php
namespace Collective;

/**
 * Pins an idea at the top of the page of its author or its space, or lets it go again.
 *
 *     $post = make('post', [], ada());
 *     Action::run('pin', $post, [], ada()); Action::run('pin', $post, [], ada());
 *     $post->pinned  →  null
 */
return function (Idea $idea, array $values): void {
    $idea->pinned = match ($values['state'] ?? '') { 'on' => true, 'off' => null, default => $idea->pinned ? null : true };
};
