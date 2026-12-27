<?php
namespace Collective;

/**
 * Returns the settings of one page as fields, or all of them.
 *
 *     array_slice(array_keys(Setting::fields('network')), 0, 2)  →  ['name', 'description']
 *     [isset(Setting::fields('network')['rules']), isset(Setting::fields('network')['crawlers']), isset(Setting::fields('all')['crawlers'])]  →  [false, false, true]
 */
return function (string $page): array {
    $facts = [];
    foreach (Settings::all() as $name => $word) { if (($page === 'all' ? $word->page : $word->page === $page) && ! $word->inner) { $facts[$name] = array_diff_key($word->facts, ['page' => 0, 'stored' => 0, 'isList' => 0]) + ['order' => $word->order, 'type' => $word->type]; } }
    return Field::list($facts);
};
