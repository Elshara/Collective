<?php
namespace Collective;

/**
 * Returns whether somebody may see who comes to an event.
 *
 *     $event = make('event', ['time' => ['from' => time() + 9000], 'answers' => 'guests'], ada());
 *     [$event->word()->showsGuests($event, ada()), $event->word()->showsGuests($event, ben())]  →  [true, false]
 *     Link::add(ben()->id, 'attends', $event->id, 'yes');
 *     $event->word()->showsGuests($event, ben())  →  true
 */
return function (Thing $event, Person $person): bool {
    if ($person->id && ($event->person === $person->id || $person->may('edit', $event))) { return true; }
    return match ($event->answers ?? 'everyone') { 'host' => false, 'guests' => $person->id && in_array(Link::value($person->id, 'attends', $event->id), ['yes', 'maybe'], true), default => true };
};
