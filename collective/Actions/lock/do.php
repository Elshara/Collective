<?php
namespace Collective;

/**
 * Closes a conversation, or opens it again.
 *
 *     $post = make('post', [], ada()); Action::run('lock', $post, [], ada());
 *     Action::run('reply', $post, ['text' => 'x'], ben())->isGood()  →  false
 */
return function (Idea $idea, array $values): void {
    $idea->locked = match ($values['state'] ?? '') { 'on' => true, 'off' => null, default => $idea->locked ? null : true };
};
