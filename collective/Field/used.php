<?php
namespace Collective;

/**
 * Returns the values that have been entered in a field so far, the most frequent first: value => value. Only what everybody
 * can see counts, so that nobody learns anything from a list of suggestions.
 *
 *     make('job', ['title' => 'Gardener', 'company' => 'Flora']); make('job', ['title' => 'Florist', 'company' => 'Flora']);
 *     make('job', ['title' => 'Spy', 'company' => 'Secret', 'audience' => 'me']); make('job', ['title' => 'Cook', 'company' => 'Unfinished', 'state' => 'draft']);
 *     Field::used(Field::all('job')['company'])  →  ['Flora' => 'Flora']
 */
return function (Field $field, int $most = 100): array {
    $values = Db::column('SELECT v.text FROM {idea_value} v JOIN {idea} t ON t.id = v.idea WHERE v.field = ? AND v.text <> \'\' AND t.state = \'public\' AND t.gate = 0 AND t.audience IN (\'\', \'everyone\') GROUP BY v.text ORDER BY COUNT(*) DESC, v.text LIMIT ' . $most, [$field->name]);
    return $values ? array_combine($values, $values) : [];
};
