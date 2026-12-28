<?php
namespace Collective;

/**
 * Returns whether a network shows nothing at all to people without an account, whatever somebody has chosen for a single idea.
 *
 *     Network::isClosed()  →  false
 *     Setting::set('privacy', 'members');
 *     Network::isClosed()  →  true
 */
return function (): bool {
    return Setting::get('privacy') === 'members';
};
