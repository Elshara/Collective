<?php
namespace Collective;

/**
 * Returns the answers from which people choose: value => title.
 *
 *     (new Field('size', ['type' => 'choice', 'options' => ['s' => 'Small', 'l' => 'Large']]))->options()  →  ['s' => 'Small', 'l' => 'Large']
 *     (new Field('size', ['type' => 'choice', 'options' => ['Small', 'Large']]))->options()  →  ['Small' => 'Small', 'Large' => 'Large']
 *     (new Field('size', ['type' => 'choice', 'options' => "s = Small\nl = Large"]))->options()  →  ['s' => 'Small', 'l' => 'Large']
 */
return function (Field $field): array {
    $options = [];
    $given = $field->options ?? [];
    if ($given instanceof \Closure) { $given = $given(); }
    foreach (is_string($given) ? Text::lines($given) : $given as $value => $title) {
        if (is_int($value) && preg_match('/^([\w-]+)\s*=\s*(.+)$/u', (string) $title, $part)) { [, $value, $title] = $part; }
        $options[is_int($value) && array_is_list((array) $given) ? $title : $value] = t((string) $title);
    }
    return $options;
};
