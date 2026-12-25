<?php
namespace Collective;

/**
 * Returns the names of all icons.
 *
 *     in_array('heart', Icon::names())  →  true
 */
return function (): array {
    static $names = null;
    if ($names === null) { preg_match_all('/<symbol id="([\w-]+)"/', file_get_contents(ROOT . '/Look/icons.svg'), $match); $names = $match[1]; }
    return $names;
};
