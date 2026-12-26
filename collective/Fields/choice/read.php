<?php
namespace Collective;

/**
 * Checks that the answer is one of those offered. The title of an answer is understood as well.
 *
 *     $field = new Field('size', ['type' => 'choice', 'options' => ['s' => 'Small', 'l' => 'Large']]);
 *     [$field->read('s'), $field->read('large'), $field->read('')]  →  ['s', 'l', null]
 *     $field->read('huge')  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): ?string {
    $value = is_scalar($sent) ? trim((string) $sent) : '';
    if ($value === '') { return null; }
    $options = $field->options();
    if (isset($options[$value])) { return $value; }
    foreach ($options as $key => $title) { if (mb_strtolower($title) === mb_strtolower($value)) { return (string) $key; } }
    if ($field->grows) { return mb_substr(\Collective_Text::clean($value), 0, (int) ($field->most ?? 100)); }
    if ($value === $before) { return $value; }
    throw new Problem(t('Please choose one of the answers.'), $field->name);
};
