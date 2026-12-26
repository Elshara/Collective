<?php
namespace Collective;

/**
 * Tells whether a person may take a thing along: always what they have made or look after; what others have made only if
 * everybody can read it anyway. People are taken along only by those who look after the network.
 *
 *     $open = make('post', [], ben()); $closed = make('post', ['audience' => 'members'], ben());
 *     [Export::may(ada(), $open), Export::may(ada(), $closed), Export::may(ben(), $closed), Export::may(cora(), $closed)]  →  [true, false, true, true]
 *     [Export::may(ada(), ben()), Export::may(ada(), ada()), Export::may(cora(), ben())]  →  [false, true, true]
 */
return static function (Person $person, Thing $thing): bool {
    if ($person->id && $thing->person === $person->id) { return true; }
    if ($thing->kind === 'message' || ! $person->sees($thing)) { return false; }
    if (array_intersect($thing->kind === 'person' ? ['administrator'] : ['moderator', 'guide', 'host'], $person->roles($thing))) { return true; }
    return $thing->kind !== 'person' && $thing->audience === 'everyone' && $thing->state === 'public';
};
