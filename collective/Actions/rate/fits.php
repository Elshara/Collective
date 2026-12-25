<?php
namespace Collective;

/**
 * People can rate what others have made, if the kind has ratings.
 *
 *     [Action::fits(Actions::get('rate'), make('product'), ben()), Action::fits(Actions::get('rate'), make('product'), ada()), Action::fits(Actions::get('rate'), make('post'), ben())]  →  [true, false, false]
 */
return function (Thing $thing, Person $person): bool {
    return $thing->person !== $person->id && (bool) $thing->word()->ratings;
};
