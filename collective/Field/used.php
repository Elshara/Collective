<?php
namespace Collective;

/**
 * Returns the values that have been entered in a field so far, the most frequent first: value => value.
 *
 *     make('job', ['title' => 'Gardener', 'company' => 'Flora']); make('job', ['title' => 'Florist', 'company' => 'Flora']);
 *     Field::used(Field::all('job')['company'])  →  ['Flora' => 'Flora']
 */
return function (Field $field, int $most = 100): array {
    $values = Db::column('SELECT text FROM {thing_value} WHERE field = ? AND text <> \'\' GROUP BY text ORDER BY COUNT(*) DESC, text LIMIT ' . $most, [$field->name]);
    return $values ? array_combine($values, $values) : [];
};
