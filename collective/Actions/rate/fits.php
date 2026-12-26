<?php
namespace Collective;

/**
 * People can rate what others have made, if the kind has ratings.
 *
 *     [Action::fits(Actions::get('rate'), make('product'), ben()), Action::fits(Actions::get('rate'), make('product'), ada()), Action::fits(Actions::get('rate'), make('post'), ben())]  →  [true, false, false]
 */
return function (Idea $idea, Person $person): bool {
    return $idea->person !== $person->id && (bool) $idea->word()->ratings;
};
