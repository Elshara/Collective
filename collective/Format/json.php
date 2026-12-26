<?php
namespace Collective;

/**
 * Writes a value as JSON, without what is empty at the top.
 *
 *     Format::json(['a' => 'ä/', 'b' => null, 'c' => '', 'd' => [], 'e' => 0, 'f' => false])  →  '{"a":"ä/","e":0,"f":false}'
 */
return function (array $value): string {
    return json_encode(array_filter($value, static fn ($one) => $one !== null && $one !== '' && $one !== []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PRESERVE_ZERO_FRACTION);
};
