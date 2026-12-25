<?php
namespace Collective;

/**
 * Splits what somebody has typed into lines, without empty ones and spaces around them.
 *
 *     Text::lines(" one \r\n\n two")  →  ['one', 'two']
 */
return function (?string $text): array {
    return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $text)), static fn ($line) => $line !== ''));
};
