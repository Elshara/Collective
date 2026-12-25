<?php
namespace Collective;

/**
 * Nobody follows themselves.
 *
 *     [Action::fits(Actions::get('follow'), ada(), ben()), Action::fits(Actions::get('follow'), ada(), ada())]  →  [true, false]
 */
return function (Thing $thing, Person $person): bool {
    return $thing->id !== $person->id;
};
