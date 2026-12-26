<?php
namespace Collective;

/**
 * Returns whether the network has a real address, unlike one that is being tried out on somebody's own computer. Only then
 * do other servers hear from it.
 *
 *     [Network::isPublic('garden.org'), Network::isPublic('localhost'), Network::isPublic('garden.test'), Network::isPublic('192.168.1.5')]  →  [true, false, false, false]
 */
return function (?string $host = null): bool {
    return (bool) preg_match('/^(?!.*(?:localhost|\.(?:local|test|invalid|example|internal|lan|home))(?::\d+)?$)[a-z0-9-]+(?:\.[a-z0-9-]+)*\.[a-z]{2,}(?::\d+)?$/', $host ?? Request::host());
};
