<?php
namespace Collective;

/**
 * Makes the rows for filtering a list: field, comparison and value, all of which must be true. More rows can be added.
 *
 *     str_contains(View::conditions(new View(['kinds' => ['event']], ['where' => [['time', 'next', '7']]], '/events')), 'name="where[0][0]"')  →  true
 */
return function (View $view): Html {
    $fields = $view->fields();
    if (! $fields) { return Html::raw(''); }
    $rows = array_values(array_filter((array) ($view->chosen['where'] ?? []), 'is_array'));
    $rows[] = ['', '', ''];
    return Html::div(['data-does' => 'rows', 'data-name' => 'where', 'data-title' => t('One more condition')], array_map(static fn ($row, $n) => View::filterRow($fields, $row, "where[$n]"), $rows, array_keys($rows)));
};
