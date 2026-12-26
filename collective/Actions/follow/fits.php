<?php
namespace Collective;

/**
 * Nobody follows themselves. People from elsewhere can be followed only if their network tells us what is new (actor).
 *
 *     [Action::fits(Actions::get('follow'), ada(), ben()), Action::fits(Actions::get('follow'), ada(), ada())]  →  [true, false]
 */
return function (Idea $idea, Person $person): bool {
    return $idea->id !== $person->id && ($idea->kind !== 'person' || $idea->origin === '' || $idea->actor);
};
