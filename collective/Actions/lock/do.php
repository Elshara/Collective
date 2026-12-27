<?php
namespace Collective;

/**
 * Closes a conversation, or opens it again. It remembers who has closed it.
 *
 *     $post = make('post', [], ada()); Action::run('lock', $post, [], ada());
 *     [Action::run('reply', $post, ['text' => 'x'], ben())->isGood(), $post->locked === ada()->id]  →  [false, true]
 */
return function (Idea $idea, array $values, Person $person): void {
    $idea->locked = match ($values['state'] ?? '') { 'on' => $idea->locked ?: $person->id, 'off' => null, default => $idea->locked ? null : $person->id };
};
