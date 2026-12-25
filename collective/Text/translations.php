<?php
namespace Collective;

/**
 * Returns the translations of the current language: English text => translation, or => list of plural forms. The texts of
 * the program are in collective/Languages/; what the owner has changed comes first.
 *
 *     Text::translations()  →  []
 */
return function (): array {
    static $known = [];
    $code = Text::language();
    if (isset($known[$code])) { return $known[$code]; }
    $translations = [];
    foreach (array_unique([strtok($code, '-'), $code]) as $name) {
        if (preg_match('/^[\w-]+$/D', $name) && is_file($file = ROOT . "/Languages/$name.php")) { $translations = (require $file) + $translations; }
    }
    $own = json_decode((string) \Collective_Settings::text("words.$code"), true);
    return $known[$code] = (is_array($own) ? $own : []) + $translations;
};
