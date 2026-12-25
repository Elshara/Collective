<?php
namespace Collective;

/**
 * Describes the tags for programs.
 *
 *     (new Field('tags', ['type' => 'tags', 'title' => 'Tags']))->schema()  →  ['type' => 'array', 'items' => ['type' => 'string'], 'title' => 'Tags']
 */
return function (Field $field): array {
    return ['type' => 'array', 'items' => ['type' => 'string']] + array_filter(['title' => (string) $field->title, 'description' => (string) $field->help]);
};
