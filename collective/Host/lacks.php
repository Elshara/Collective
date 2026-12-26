<?php
namespace Collective;

/**
 * Returns which of these parts of PHP are missing here.
 *
 *     Host::lacks('json', 'magic')  →  ['magic']
 *     Host::$without = ['json'];
 *     Host::lacks('json', 'pcre')  →  ['json']
 *     Host::$without = [];
 *     Host::lacks('json', 'pcre')  →  []
 */
return function (string ...$parts): array {
    return array_values(array_filter($parts, static fn ($part) => ! extension_loaded($part) || in_array($part, Host::$without, true)));
};
