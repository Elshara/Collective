<?php
namespace Collective;

/**
 * Only what everyone or all members may see can be shared, so that nothing gets out of a closed circle.
 *
 *     [Action::fits(Actions::get('share'), make('post'), ben()), Action::fits(Actions::get('share'), make('post', ['audience' => 'followers']), ada())]  →  [true, false]
 */
return function (Thing $thing, Person $person): bool {
    return in_array($thing->audience, ['everyone', 'members'], true);
};
