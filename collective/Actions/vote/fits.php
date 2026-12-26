<?php
namespace Collective;

/**
 * People can vote until the poll ends.
 *
 *     [Action::fits(Actions::get('vote'), make('poll', ['ends' => time() + 60]), ben()), Action::fits(Actions::get('vote'), make('poll', ['ends' => time() - 60]), ben())]  →  [true, false]
 */
return fn (Thing $poll, Person $person): bool => ! $poll->ends || $poll->ends > time();
