<?php
namespace Collective;

/**
 * Makes "sharing" from "share".
 *
 *     array_map(static fn ($do) => (Names::get('doing')->part('en'))(['do' => $do]), ['share', 'tag', 'reply', 'see', 'tie', 'edit', 'begin', 'take along'])  →  ['sharing', 'tagging', 'replying', 'seeing', 'tying', 'editing', 'beginning', 'taking along']
 */
return function (array $names): string {
    [$verb, $rest] = preg_split('/(?= )/', (string) $names['do'], 2) + ['', ''];
    return match (true) {
        (bool) preg_match('/ie$/', $verb) => substr($verb, 0, -2) . 'ying',
        (bool) preg_match('/[^eoy]e$/', $verb) => substr($verb, 0, -1) . 'ing',
        default => $verb . (Name::doubles($verb) ? substr($verb, -1) : '') . 'ing',
    } . $rest;
};
