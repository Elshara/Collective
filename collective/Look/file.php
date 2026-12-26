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
    return '/collective/' . Look::version() . (str_ends_with($name, '.js') ? '/Scripts/' : '/Look/') . $name;
};
