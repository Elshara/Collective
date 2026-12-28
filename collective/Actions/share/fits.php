<?php
namespace Collective;

/**
 * Only what everyone or all members may see can be shared, so that nothing gets out of a closed circle.
 *
 *     [Action::fits(Actions::get('share'), make('post'), ben()), Action::fits(Actions::get('share'), make('post', ['audience' => 'followers']), ada())]  →  [true, false]
 *
 * And only what whoever has built the format wants to be shared.
 *
 *     make('kind', ['name' => 'wish', 'title' => 'Wish', 'plural' => 'Wishes', 'sharing' => false], olivia());
 *     Action::fits(Actions::get('share'), make('wish'), ben())  →  false
 */
return function (Idea $idea, Person $person): bool {
    return $idea->word()->sharing !== false && in_array($idea->audience, ['everyone', 'members'], true);
};
