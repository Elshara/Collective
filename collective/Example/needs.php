<?php
namespace Collective;

/**
 * Returns the names of the steps without which a step cannot be done.
 *
 *     Example::needs(['also' => ['kind' => 'view', 'place' => '{page}'], 'with' => ['title' => 'New', 'view' => ['kinds' => ['{topic}'], 'group' => '{about?}']]])  →  ['page', 'topic']
 *     Example::needs(['with' => ['title' => 'Topic']])  →  []
 */
return function (array $step): array {
    $needs = [];
    $values = array_intersect_key($step, ['about' => 0, 'also' => 0, 'with' => 0]);
    array_walk_recursive($values, static function ($value) use (&$needs) { if (is_string($value) && preg_match('/^(?:\w+:)?\{(\w+)\}$/D', $value, $match)) { $needs[] = $match[1]; } });
    return array_values(array_unique($needs));
};
