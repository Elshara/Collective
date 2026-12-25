<?php
namespace Collective;

/**
 * Makes a value of a text, for imports: what a table has in the column of the field.
 *
 *     (new Field('city', []))->parse(' Rome ')  →  'Rome'
 *     (new Field('colours', ['type' => 'choices', 'options' => ['red' => 'Red', 'blue' => 'Blue']]))->parse('Red, blue')  →  ['red', 'blue']
 */
return function (Field $field, string $text): mixed {
    return $field->read($text, null);
};
