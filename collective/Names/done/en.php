<?php
namespace Collective;

/**
 * Makes "written" from "write". Most verbs have the same form as for "somebody did it".
 *
 *     array_map(static fn ($do) => (Names::get('done')->part('en'))(['do' => $do]), ['share', 'write', 'take along', 'hide'])  →  ['shared', 'written', 'taken along', 'hidden']
 */
return function (array $names): string {
    [$verb, $rest] = preg_split('/(?= )/', (string) $names['do'], 2) + ['', ''];
    $known = Name::irregular('verbs')[$verb][1] ?? null;
    return $known !== null ? $known . $rest : (Names::get('did')->part('en'))($names);
};
