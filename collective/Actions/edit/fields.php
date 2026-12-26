<?php
namespace Collective;

/**
 * The fields of the thing.
 *
 *     isset(Action::fields(Actions::get('edit'), [make('event')])['time'])  →  true
 */
return function (array $things, array $values): array {
    return $things ? Field::askedIn($things[0]->kind, Thing::get($things[0]->place)) : [];
};
