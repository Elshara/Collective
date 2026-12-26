<?php
namespace Collective;

/**
 * What somebody has chosen the last time.
 *
 *     $import = make('import', ['options' => ['kinds' => ['post' => 'note'], 'columns' => [1 => 'text'], 'audience' => 'me']]);
 *     (Actions::get('begin_import')->part('before'))([$import], [])  →  ['audience' => 'me', 'as_post' => 'note', 'column_1' => 'text']
 */
return function (array $ideas, array $values): array {
    $import = reset($ideas);
    $options = $import instanceof Import ? (array) $import->options : [];
    if (! $options) { return []; }
    $before = array_diff_key($options, ['kinds' => 0, 'columns' => 0]);
    if ($import->every) { $before['every'] = $import->every; }
    foreach ($import->found ? array_keys((array) $import->found) + array_keys((array) ($options['kinds'] ?? [])) : array_keys((array) ($options['kinds'] ?? [])) as $found) { $before["as_$found"] = $options['kinds'][$found] ?? ''; }
    if (! isset($values['kind']) || $values['kind'] === ($options['kind'] ?? '')) { foreach ((array) ($options['columns'] ?? []) as $n => $field) { $before["column_$n"] = $field; } }
    return $before;
};
