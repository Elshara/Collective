<?php
namespace Collective;

/**
 * Returns the address of a style sheet, a picture or a script of the program. The version is part of it, so browsers can
 * keep the file for a year and still get the new one after an update.
 *
 *     (bool) preg_match('@^/collective/[0-9a-f]{8}/Look/base\.css$@', Look::file('base.css'))  →  true
 *     (bool) preg_match('@^/collective/[0-9a-f]{8}/Scripts/start\.js$@', Look::file('start.js'))  →  true
 */
return function (string $name): string {
    $folder = str_ends_with($name, '.js') ? 'Scripts' : 'Look';
    // Before there is a network, nobody knows whether the server follows the rules for such addresses
    return Config::installed() ? '/collective/' . Look::version() . "/$folder/$name" : Request::directory() . "/collective/$folder/$name";
};
