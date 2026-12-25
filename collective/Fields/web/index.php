<?php
namespace Collective;

/**
 * Addresses can be grouped by the website.
 *
 *     (new Field('web', ['type' => 'web']))->index('https://www.example.com/a')  →  [['example.com', null], ['https://www.example.com/a', null]]
 */
return function (Field $field, mixed $value): array {
    return is_string($value) ? [[preg_replace('/^www\./', '', (string) parse_url($value, PHP_URL_HOST)), null], [$value, null]] : [];
};
