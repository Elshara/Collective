<?php
namespace Collective;

/**
 * Answers are possible until the event is over.
 *
 *     Action::fits(Actions::get('attend'), make('event', ['time' => ['from' => 5]]), ben())  →  false
 */
return function (Idea $idea, Person $person): bool {
    return ! $idea->ends || $idea->ends > time();
};
