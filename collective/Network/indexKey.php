<?php
namespace Collective;

/**
 * Returns the key with which search engines recognise messages from this network. It is no secret.
 *
 *     preg_match('/^[0-9a-f]{32}$/', Network::indexKey())  →  1
 */
return function (): string {
    return substr(hash('sha256', Crypto::sign('key', 'indexnow')), 0, 32);
};
