<?php
namespace Collective;

/**
 * Takes out what does not belong in a line of text: control characters, invisible letters, spaces at the ends.
 *
 *     Input::clean("  Ada\u{200B}\tL. \n")  →  'Ada L.'
 *     Input::clean("a\u{202E}b")  →  'ab'
 */
return function (string $text): string {
    $text = preg_replace('/[\x{200B}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2060}-\x{2069}\x{FEFF}\x{00AD}]/u', '', $text) ?? '';
    return trim(preg_replace('/[\x00-\x1F\x7F\s]+/u', ' ', $text) ?? '');
};
