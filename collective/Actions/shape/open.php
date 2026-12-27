<?php
namespace Collective;

/**
 * Returns what has to be decided about a format, and whether that has been done: what people say about themselves. Afterwards nothing is asked
 * by itself any more.
 *
 *     $open = static fn ($kind) => Actions::get('shape')->open([], ['kind' => $kind]);
 *     [$open('photo'), $open('person')]  →  [[], ['parts' => false]]
 *     Action::run('shape', null, ['kind' => 'person', 'parts' => []], olivia());
 *     $open('person')  →  ['parts' => true]
 */
return function (array $ideas, array $given): array {
    return ($given['kind'] ?? '') === 'person' ? ['parts' => (bool) Idea::called('kind', 'person')] : [];
};
