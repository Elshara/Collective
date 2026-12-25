<?php
namespace Collective;

/**
 * Describes the span for programs.
 *
 *     array_keys((new Field('time', ['type' => 'span']))->schema()['properties'])  →  ['from', 'to', 'whole']
 */
return function (Field $field): array {
    return ['type' => 'object', 'title' => (string) $field->title, 'properties' => ['from' => ['type' => 'string', 'format' => 'date-time'], 'to' => ['type' => 'string', 'format' => 'date-time'], 'whole' => ['type' => 'boolean', 'description' => 'It lasts all day']]];
};
