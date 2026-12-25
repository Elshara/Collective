<?php
namespace Collective;

/**
 * Writes a number as people write it in the current language.
 *
 *     Text::number(1234567)  →  '1,234,567'
 *     Text::number(12.5)  →  '12.5'
 *     Text::number(2, 2)  →  '2.00'
 *     Text::number(1234.5, 2, 'de')  →  '1.234,50'
 */
return function (int|float|string $number, ?int $decimals = null, ?string $language = null): string {
    $language = strtok($language ?? Text::language(), '-');
    $decimals ??= is_int($number) ? 0 : strlen(rtrim(substr(strrchr(number_format((float) $number, 6, '.', ''), '.'), 1), '0'));
    [$point, $space] = match (true) {
        in_array($language, ['de', 'es', 'it', 'nl', 'pt', 'tr', 'id', 'da', 'el', 'hr', 'ro', 'sl'], true) => [',', '.'],
        in_array($language, ['fr', 'cs', 'sk', 'fi', 'sv', 'no', 'nb', 'pl', 'ru', 'uk', 'bg', 'hu', 'lt', 'lv', 'et'], true) => [',', "\u{a0}"],
        default => ['.', ','],
    };
    return number_format((float) $number, $decimals, $point, $space);
};
