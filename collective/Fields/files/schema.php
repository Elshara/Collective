<?php
namespace Collective;

/**
 * Describes the files for programs: numbers of files that have been sent to /api/files before, see Api/keep.php.
 *
 *     (new Field('files', ['type' => 'files']))->schema()['type']  →  'array'
 */
return function (Field $field): array {
    $item = ['type' => 'object', 'properties' => ['id' => ['type' => 'string', 'description' => 'Number of an uploaded file, see POST /files'], 'alt' => ['type' => 'string', 'description' => 'Description for people who cannot see it']]];
    return array_filter(['title' => (string) $field->title, 'description' => (string) $field->help]) + ['type' => 'array', 'items' => $item];
};
