<?php
namespace Collective;

/**
 * Returns whether everybody on the internet can see an idea, even without an account.
 *
 *     Idea::isOpen(make('post'))  →  true
 *     Idea::isOpen(make('post', ['audience' => 'members']))  →  false
 *     Setting::set('privacy', 'members');
 *     Idea::isOpen(make('post'))  →  false
 */
return function (Idea $idea): bool {
    return $idea->state === 'public' && ! Network::isClosed() && Person::guest()->sees($idea);
};
