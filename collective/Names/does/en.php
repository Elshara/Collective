<?php
namespace Collective;

/**
 * Makes "shares" from "share".
 *
 *     array_map(static fn ($do) => (Names::get('does')->part('en'))(['do' => $do]), ['share', 'reply', 'publish', 'go', 'have', 'take along'])  →  ['shares', 'replies', 'publishes', 'goes', 'has', 'takes along']
 */
return function (array $names): string {
    [$verb, $rest] = preg_split('/(?= )/', (string) $names['do'], 2) + ['', ''];
    return match (true) {
        $verb === 'have' => 'has',
        $verb === 'be' => 'is',
        (bool) preg_match('/(?:s|x|z|ch|sh|[^aeiou]o|^go)$/', $verb) => $verb . 'es',
        (bool) preg_match('/[^aeiou]y$/', $verb) => substr($verb, 0, -1) . 'ies',
        default => $verb . 's',
    } . $rest;
};
