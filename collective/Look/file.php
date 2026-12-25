<?php
namespace Collective;

/**
 * Returns the address of a file in Look/ or Scripts/. It changes with every version, so browsers can keep the file.
 *
 *     Look::file('icons.svg')  →  '/collective/Look/icons.svg?' . Look::version()
 *     Look::file('start.js')  →  '/collective/Scripts/start.js?' . Look::version()
 */
return function (string $name): string {
    return '/collective/' . (str_ends_with($name, '.js') ? 'Scripts' : 'Look') . "/$name?" . Look::version();
};
