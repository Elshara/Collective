<?php
namespace Collective;

/**
 * What those who look after the network or a space have closed, only they open again.
 *
 *     $post = make('post', [], ada()); Action::run('lock', $post, [], cora());
 *     [Action::fits(Actions::get('lock'), $post, ada()), Action::fits(Actions::get('lock'), $post, cora())]  →  [false, true]
 *     Action::run('lock', $post, [], ada())->message  →  'It has been closed by those who look after it. Only they can open it again.'
 *     Action::run('lock', $post, [], cora()); Action::run('lock', $post, [], ada());
 *     Action::fits(Actions::get('lock'), $post, ada())  →  true
 */
return function (Idea $idea, Person $person): bool|string {
    $keeps = static fn (?Idea $one): bool => $one instanceof Person && array_intersect(['moderator', 'guide', 'host'], $one->roles($idea));
    return ! is_int($idea->locked) || $idea->locked === $person->id || $keeps($person) || ! $keeps(Idea::get($idea->locked)) ?: t('It has been closed by those who look after it. Only they can open it again.');
};
