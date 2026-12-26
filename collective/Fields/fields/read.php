<?php
namespace Collective;

/**
 * Checks fields that somebody has made, gives each one a name, and finds the fields that conditions mean. What the form
 * does not ask, but a program or another network has said about a field, stays.
 *
 *     $field = new Field('fields', ['type' => 'fields']);
 *     $field->read([['title' => 'Cooking time', 'type' => 'number', 'required' => '1'], ['title' => '', 'type' => 'line']])  →  [['name' => 'cooking_time', 'title' => 'Cooking time', 'type' => 'number', 'required' => true]]
 *     $field->read([['title' => 'Person'], ['title' => 'Person']])  →  [['name' => 'person_2', 'title' => 'Person', 'type' => 'line'], ['name' => 'person_3', 'title' => 'Person', 'type' => 'line']]
 *     $field->read([['title' => 'Size', 'type' => 'choice']])  →  throws
 *     $field->read([['title' => 'Size', 'type' => 'nonsense']])  →  throws
 *     $read = $field->read([['title' => 'Offer', 'type' => 'choice', 'options' => "sell = For sale\nTo give away"], ['title' => 'Price', 'type' => 'money', 'when' => [['field' => 'offer', 'is' => 'is', 'value' => 'For sale']]]]);
 *     $read[1]['when']  →  [['offer', 'is', 'sell']]
 *     $field->read([['title' => 'Price', 'when' => [['field' => 'Colour', 'is' => 'filled', 'value' => '']]]])  →  throws
 *     $field->read('[{"name": "steps", "title": "Steps", "type": "lines", "size": "large", "column": true, "auto": true}]')  →  [['name' => 'steps', 'title' => 'Steps', 'type' => 'lines', 'size' => 'large']]
 *     $field->read([['name' => 'steps', 'title' => 'All steps', 'type' => 'lines']], [['name' => 'steps', 'title' => 'Steps', 'type' => 'lines', 'size' => 'large']])[0]  →  ['name' => 'steps', 'title' => 'All steps', 'type' => 'lines', 'size' => 'large']
 */
return function (Field $field, mixed $sent, mixed $before = null): ?array {
    if (is_string($sent) && trim($sent) !== '' && ! is_array(json_decode($sent, true, 24))) { throw new Problem(t('This cannot be read. Is a bracket or a comma missing?'), $field->name); }
    // Facts that are no danger, whoever says them
    $others = array_flip(['size', 'step', 'example', 'default', 'pattern', 'accept', 'files', 'grows', 'sort', 'search', 'row_title', 'needs', 'order', 'least', 'most', 'unit', 'first', 'range']);
    $was = array_column($field->open($before), null, 'name');
    $rows = [];
    foreach ($field->open($sent) as $n => $row) {
        $name = is_string($row['name'] ?? null) ? $row['name'] : '';
        $isBase = ! empty($row['base']) && preg_match('/^\w{1,60}$/D', $name);
        $row += ['type' => $was[$name]['type'] ?? 'line'];
        $asked = $field->fields($row);
        [$values, $problems] = Form::read($asked, $row + ['_form' => 1], $was[$name] ?? [], ($field->path ?? $field->name) . "[$n]");
        unset($values['name'], $values['base']);
        if (! $isBase && ! array_filter(array_diff_key($values, ['type' => 0]))) { continue; }
        if ($problems) { $first = array_key_first($problems); throw new Problem(t('Row {n}, {field}: {problem}', ['n' => $n + 1, 'field' => t((string) $asked[$first]->title), 'problem' => $problems[$first]]), $field->name); }
        if ($isBase) { $rows[$name] = ['name' => $name, 'base' => true] + array_map(static fn ($value) => $value ?? '', array_intersect_key($values, $row)); continue; }
        // A new field gets its name from its title. One that has a name keeps it, because all answers are kept under it.
        $isFree = static fn (string $one, ?string $type = null): bool => ! isset($rows[$one]) && ($field->isInside || ! Field::taken($one, $type));
        if (! preg_match('/^[a-z]\w{0,59}$/iD', $name) || ! $isFree($name)) { $name = Field::name($name !== '' ? $name : (string) $values['title'], (string) $values['type'], $isFree); }
        $kept = array_intersect_key(array_diff_key($row, $asked) + array_diff_key($was[$name] ?? [], $asked), $others);
        $rows[$name] = ['name' => $name] + array_filter($values, static fn ($value) => ! in_array($value, [null, '', false, []], true)) + (Fields::get('structure')->part('read')($field, $kept) ?? []);
    }
    if (count($rows) > (int) $field->most) { throw new Problem(t('Please enter at most {most}.', ['most' => (int) $field->most]), $field->name); }
    $fields = Field::list($rows);
    foreach ($rows as $name => $row) {
        try { if (! empty($row['when'])) { $rows[$name]['when'] = Condition::written($row['when'], $fields); } }
        catch (Problem $problem) { throw new Problem(t('Row {n}, {field}: {problem}', ['n' => array_search($name, array_keys($rows), true) + 1, 'field' => t('Only ask if'), 'problem' => $problem->getMessage()]), $field->name); }
    }
    return array_values($rows) ?: null;
};
