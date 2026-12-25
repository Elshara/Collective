<?php
namespace Collective;

/**
 * Closes a conversation, or opens it again.
 *
 *     $post = make('post', [], ada()); Action::run('lock', $post, [], ada());
 *     Action::run('reply', $post, ['text' => 'x'], ben())->isGood()  →  false
 */
return function (Thing $thing, array $values): void {
    $thing->locked = match ($values['state'] ?? '') { 'on' => true, 'off' => null, default => $thing->locked ? null : true };
};
