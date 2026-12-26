<?php
namespace Collective;

/**
 * Not everything can be liked: it depends on the kind.
 *
 *     Action::fits(Actions::get('like'), make('post'), ben())  →  true
 */
return function (Idea $idea, Person $person): bool {
    return (bool) $idea->word()->reactions;
};
