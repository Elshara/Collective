<?php
namespace Collective;

/**
 * Answers are possible until the event is over.
 *
 *     Action::fits(Actions::get('attend'), make('event', ['time' => ['from' => 5]]), ben())  →  false
 */
return function (Thing $thing, Person $person): bool {
    return ! $thing->ends || $thing->ends > time();
};
