<?php
namespace Collective;

/**
 * Returns which plural form a language uses for a number, counted from 0. The order is that of Unicode CLDR.
 *
 *     Text::form(1, 'en')  →  0
 *     Text::form(5, 'en')  →  1
 *     Text::form(0, 'fr')  →  0
 *     Text::form(22, 'pl')  →  1
 *     Text::form(5, 'pl')  →  2
 *     Text::form(7, 'ja')  →  0
 */
return function (int $n, ?string $language = null): int {
    $n = abs($n);
    $tens = $n % 100;
    $ones = $n % 10;
    switch (strtok($language ?? Text::language(), '-')) {
        case 'ja': case 'ko': case 'zh': case 'th': case 'vi': case 'id': case 'ms': return 0;
        case 'fr': case 'pt': case 'hy': case 'fa': case 'hi': case 'bn': return $n > 1 ? 1 : 0;
        case 'cs': case 'sk': return $n === 1 ? 0 : ($n >= 2 && $n <= 4 ? 1 : 2);
        case 'pl': return $n === 1 ? 0 : ($ones >= 2 && $ones <= 4 && ($tens < 12 || $tens > 14) ? 1 : 2);
        case 'ru': case 'uk': case 'be': case 'sr': case 'hr': case 'bs':
            return $ones === 1 && $tens !== 11 ? 0 : ($ones >= 2 && $ones <= 4 && ($tens < 12 || $tens > 14) ? 1 : 2);
        case 'ro': return $n === 1 ? 0 : ($n === 0 || $tens > 0 && $tens < 20 ? 1 : 2);
        case 'lt': return $ones === 1 && $tens !== 11 ? 0 : ($ones >= 2 && ($tens < 11 || $tens > 19) ? 1 : 2);
        case 'ar': return $n < 3 ? $n : ($tens >= 3 && $tens <= 10 ? 3 : ($tens >= 11 ? 4 : 5));
        default: return $n === 1 ? 0 : 1;
    }
};
