<?php
namespace Collective;

/**
 * Nobody follows themselves. People from elsewhere can be followed only if their network tells us what is new (actor).
 *
 *     [Action::fits(Actions::get('follow'), ada(), ben()), Action::fits(Actions::get('follow'), ada(), ada())]  →  [true, false]
 */
return function (Thing $thing, Person $person): bool {
    return $thing->id !== $person->id && ($thing->kind !== 'person' || $thing->origin === '' || $thing->actor);
};
