<?php
namespace Collective;

/**
 * Adds who organises the event.
 *
 *     Thing::described(make('event', ['time' => ['from' => 1800000000]], ada()))['organizer']['name']  →  'Ada'
 */
return function (Thing $event, \Closure $full): array {
    $space = Space::around($event);
    return ['organizer' => $space ? ['@type' => 'Organization', 'name' => $space->title, 'url' => $space->url(true)] : ['@type' => 'Person', 'name' => $event->author()->title, 'url' => $event->author()->url(true)],
        'maximumAttendeeCapacity' => $event->seats ? (int) $event->seats : null];
};
