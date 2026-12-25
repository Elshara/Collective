<?php
namespace Collective;

/**
 * Nobody reports what they have posted themselves.
 *
 *     [Action::fits(Actions::get('report'), make('post'), ben()), Action::fits(Actions::get('report'), make('post'), ada())]  →  [true, false]
 */
return function (Thing $thing, Person $person): bool {
    return $thing->person !== $person->id;
};
