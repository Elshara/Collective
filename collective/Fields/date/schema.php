<?php
namespace Collective;

/**
 * Describes the day for programs.
 *
 *     (new Field('taken', ['type' => 'date', 'title' => 'Taken on']))->schema()  →  ['type' => 'string', 'format' => 'date', 'title' => 'Taken on']
 */
return function (Field $field): array {
    return ['type' => 'string', 'format' => $field->type()->name === 'date' ? 'date' : 'date-time'] + array_filter(['title' => (string) $field->title, 'description' => (string) $field->help]);
};
