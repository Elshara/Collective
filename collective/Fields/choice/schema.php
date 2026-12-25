<?php
namespace Collective;

/**
 * Describes the possible answers for programs.
 *
 *     (new Field('size', ['type' => 'choice', 'title' => 'Size', 'options' => ['s' => 'Small']]))->schema()  →  ['type' => 'string', 'title' => 'Size', 'enum' => ['s']]
 */
return function (Field $field): array {
    $options = array_map('strval', array_keys($field->options()));
    $type = ['type' => 'string'] + ($options && ! $field->grows && count($options) < 60 ? ['enum' => $options] : []);
    $about = array_filter(['title' => (string) $field->title, 'description' => (string) $field->help]);
    return $field->type()->is('choices') ? ['type' => 'array', 'items' => $type] + $about : ['type' => 'string'] + $about + $type;
};
