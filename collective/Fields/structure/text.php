<?php
namespace Collective;

/**
 * Writes the value the way programs write it.
 *
 *     (new Field('x', ['type' => 'structure']))->text(['a' => 1, 'b' => ['é']])  →  "{\n    \"a\": 1,\n    \"b\": [\n        \"é\"\n    ]\n}"
 *     (new Field('x', ['type' => 'structure']))->text(null)  →  ''
 */
return function (Field $field, mixed $value): string {
    return $value === null || $value === [] || $value === '' ? '' : (string) json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
};
