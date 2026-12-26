<?php
namespace Collective;

/**
 * The fields of each entry, and an empty entry for another one.
 *
 *     $field = new Field('stops', ['type' => 'list', 'fields' => ['town' => ['title' => 'Town']]]);
 *     substr_count($field->input([['town' => 'Rome']], 'stops'), 'class="entry"')  →  2
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $fields = Field::list((array) $field->fields);
    $entries = array_values((array) $value);
    if (count($entries) < (int) $field->most) { $entries[] = []; }
    return Html::div(['class' => 'entries', 'data-does' => 'rows', 'data-name' => $name, 'data-most' => $field->most], array_map(static fn ($entry, $n) => Html::div(['class' => 'entry'], Form::fields($fields, (array) $entry, [], "{$name}[$n]")), $entries, array_keys($entries)));
};
