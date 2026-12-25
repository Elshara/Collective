<?php
namespace Collective;

/**
 * The fields of the group.
 *
 *     $field = new Field('size', ['type' => 'group', 'fields' => ['w' => ['type' => 'number', 'title' => 'Width']]]);
 *     str_contains($field->input(['w' => 5], 'size'), 'name="size[w]"')  →  true
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    return Html::div(['class' => 'group'], Form::fields(Field::list((array) $field->fields), (array) $value, [], $name));
};
