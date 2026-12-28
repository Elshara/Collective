<?php
namespace Collective;

/**
 * Stands below the sentences about a format: what it asks, one question after the other, and which buttons stand on each idea of it.
 *
 *     str_contains((string) Actions::get('shape')->below([], ['kind' => 'photo']), 'Which photo is it?')  →  true
 *     Actions::get('shape')->below([], [])  →  null
 */
return function (array $ideas, array $given): ?Html {
    $kind = Kinds::find(is_string($given['kind'] ?? null) ? $given['kind'] : '');
    return $kind ? Html::join([Kind::questions($kind), Kind::buttons($kind)]) : null;
};
