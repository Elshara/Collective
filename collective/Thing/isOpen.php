<?php
namespace Collective;

/**
 * Returns whether everybody on the internet can see a thing, even without an account.
 *
 *     Thing::isOpen(make('post'))  →  true
 *     Thing::isOpen(make('post', ['audience' => 'members']))  →  false
 *     Setting::set('privacy', 'members');
 *     Thing::isOpen(make('post'))  →  false
 */
return function (Thing $thing): bool {
    return $thing->state === 'public' && Setting::get('privacy') !== 'members' && Person::guest()->sees($thing);
};
