<?php
namespace Collective;

/**
 * Makes "shared" from "share", and "wrote" from "write".
 *
 *     array_map(static fn ($do) => (Names::get('did')->part('en'))(['do' => $do]), ['share', 'write', 'reply', 'tag', 'edit', 'follow', 'take along', 'unpin'])  →  ['shared', 'wrote', 'replied', 'tagged', 'edited', 'followed', 'took along', 'unpinned']
 */
return function (array $names): string {
    [$verb, $rest] = preg_split('/(?= )/', (string) $names['do'], 2) + ['', ''];
    return (Name::irregular('verbs')[$verb][0] ?? match (true) {
        (bool) preg_match('/e$/', $verb) => $verb . 'd',
        (bool) preg_match('/[^aeiou]y$/', $verb) => substr($verb, 0, -1) . 'ied',
        default => $verb . (Name::doubles($verb) ? substr($verb, -1) : '') . 'ed',
    }) . $rest;
};
