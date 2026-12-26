<?php
namespace Collective;

/**
 * Tells whether a person may take an idea along: always what they have made or look after; what others have made only if
 * everybody can read it anyway. People are taken along only by those who look after the network. When a network moves as a
 * whole, its owner takes everything along, drafts included, so that nobody loses anything; only messages stay.
 *
 *     $open = make('post', [], ben()); $closed = make('post', ['audience' => 'members'], ben());
 *     [Export::may(ada(), $open), Export::may(ada(), $closed), Export::may(ben(), $closed), Export::may(cora(), $closed)]  →  [true, false, true, true]
 *     [Export::may(ada(), ben()), Export::may(ada(), ada()), Export::may(cora(), ben())]  →  [false, true, true]
 *     $draft = make('post', ['state' => 'draft'], ben());
 *     [Export::may(olivia(), $draft), Export::may(olivia(), $draft, true), Export::may(cora(), $draft, true)]  →  [false, true, false]
 */
return static function (Person $person, Idea $idea, bool $isMove = false): bool {
    if ($person->id && $idea->person === $person->id) { return true; }
    if ($isMove && $idea->kind !== 'message' && in_array('owner', $person->rank(), true)) { return true; }
    if ($idea->kind === 'message' || ! $person->sees($idea)) { return false; }
    if (array_intersect($idea->kind === 'person' ? ['administrator'] : ['moderator', 'guide', 'host'], $person->roles($idea))) { return true; }
    return $idea->kind !== 'person' && $idea->audience === 'everyone' && $idea->state === 'public';
};
