<?php
namespace Collective;

/**
 * Returns the words that are marked with # in a plain text.
 *
 *     Text::tags('Red #roses, #Größe and &#39; https://x.example/#top #5')  →  ['roses', 'Größe']
 */
return function (string $text): array {
    preg_match_all('/(?<![\w&\/#])#([\p{L}\p{N}_]*[\p{L}_][\p{L}\p{N}_]*)/u', $text, $match);
    return array_values(array_unique($match[1]));
};
