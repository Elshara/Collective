<?php
namespace Collective;

/**
 * Voting is possible until the poll ends.
 *
 *     [Action::fits(Actions::get('vote'), make('poll', ['options' => ['a', 'b']]), ben()), Action::fits(Actions::get('vote'), make('poll', ['options' => ['a', 'b'], 'ends' => 5]), ben())]  →  [true, false]
 */
return function (Thing $thing, Person $person): bool {
    return ! $thing->ends || $thing->ends > time();
};
