<?php
namespace Collective;

/**
 * Which field, and its new value. All fields that the things have in common can be chosen.
 *
 *     array_keys(Action::fields(Actions::get('change'), [make('quote')], ['field' => 'by']))  →  ['field', 'by']
 */
return function (array $things, array $values): array {
    $fields = null;
    foreach ($things as $thing) { $of = Field::asked($thing->kind); $fields = $fields === null ? $of : array_intersect_key($fields, $of); }
    $fields = $fields ?? Field::asked('any');
    $chosen = is_string($values['field'] ?? null) ? $values['field'] : '';
    return Field::list(['field' => ['type' => 'choice', 'title' => 'Which field?', 'required' => true, 'steers' => true, 'options' => array_map(static fn ($field) => (string) ($field->title ?? $field->name), $fields)]]) + (isset($fields[$chosen]) ? [$chosen => $fields[$chosen]] : []);
};
