<?php
namespace Collective;

/**
 * Files can be filtered by their type.
 *
 *     (new Field('files', ['type' => 'files']))->index([['url' => '/files/a.png', 'type' => 'image/png', 'size' => 2000]])  →  [['image/png', 2000.0]]
 */
return function (Field $field, mixed $value): array {
    return array_map(static fn ($file) => [$file['type'] ?? '', (float) ($file['size'] ?? 0)], File::list($value));
};
