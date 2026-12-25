<?php
namespace Collective;

/**
 * Returns the addresses of the files.
 *
 *     (new Field('files', ['type' => 'files']))->text([['url' => '/files/a.png', 'alt' => 'Red roses']])  →  '/files/a.png'
 */
return function (Field $field, mixed $value): string {
    return implode("\n", array_map(static fn ($file) => $file['url'] ?? '', File::list($value)));
};
