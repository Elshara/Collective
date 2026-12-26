<?php
namespace Collective;

/**
 * Repairs the texts in archives from Facebook and Instagram, in which each letter outside of English has been taken apart.
 *
 *     Formats::get('facebook')->fixed(['title' => "Gr\u{C3}\u{BC}n \u{F0}\u{9F}\u{8C}\u{B9}", 'n' => 5])  →  ['title' => 'Grün 🌹', 'n' => 5]
 *     Formats::get('facebook')->fixed(['title' => 'Grün 🌹'])  →  ['title' => 'Grün 🌹']
 */
return function (array $values): array {
    array_walk_recursive($values, static function (&$value) {
        if (! is_string($value) || ! preg_match('/[\x{80}-\x{FF}]/u', $value) || preg_match('/[^\x{00}-\x{FF}]/u', $value)) { return; }
        $text = mb_convert_encoding($value, 'ISO-8859-1', 'UTF-8');
        if (mb_check_encoding($text, 'UTF-8')) { $value = $text; }
    });
    return $values;
};
