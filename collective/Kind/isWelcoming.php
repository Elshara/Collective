<?php
namespace Collective;

/**
 * Returns whether visitors can begin anything at all here before they have an account. Then they need the tools for writing as well.
 *
 *     Kind::isWelcoming()  →  false
 *     welcomes('post', 'reply');
 *     Kind::isWelcoming()  →  true
 *     Setting::set('privacy', 'members');
 *     Kind::isWelcoming()  →  false
 */
return function (): bool {
    return ! Network::isClosed() && array_filter(Kinds::all(), static fn ($kind) => $kind->guests && Kind::isOn($kind));
};
