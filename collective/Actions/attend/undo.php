<?php
namespace Collective;

/**
 * Gives the answer that somebody has given before. Whoever has moved up from the waiting list meanwhile keeps the place.
 *
 *     $event = make('event', ['time' => ['from' => time() + 9999], 'seats' => 1], cora());
 *     Action::run('attend', $event, ['value' => 'yes'], ada()); Action::run('attend', $event, ['value' => 'yes'], ben());
 *     Action::run('attend', $event, ['value' => 'no'], ada());
 *     [Link::value(ada()->id, 'attends', $event->id), Link::value(ben()->id, 'attends', $event->id)]  →  ['no', 'yes']
 *     Action::run('undo', null, ['step' => 'last'], ada());
 *     [Link::value(ada()->id, 'attends', $event->id), Link::value(ben()->id, 'attends', $event->id)]  →  ['waits', 'yes']
 */
return function (Idea $event, array $row, Person $person): void {
    $was = null;
    foreach ((array) ($row['was']['_links'] ?? []) as [$source, $relation, , $old]) { if ($source === $person->id && $relation === 'attends') { $was = $old; } }
    $attend = Actions::get('attend');
    $value = $was['value'] ?? 'no';
    $attend->do($event, ['value' => $value === 'waits' ? 'yes' : $value, 'number' => (int) ($was['number'] ?? 0)], $person, new Outcome($attend));
    if (! $was) { Link::remove($person->id, 'attends', $event->id); $event->recount(); }
};
