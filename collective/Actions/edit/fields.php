<?php
namespace Collective;

/**
 * The fields of the idea.
 *
 *     isset(Action::fields(Actions::get('edit'), [make('event')])['time'])  →  true
 */
return function (array $ideas, array $values): array {
    return $ideas ? Field::askedIn($ideas[0]->kind, Idea::get($ideas[0]->place)) : [];
};
