<?php
namespace Collective;

/**
 * Returns where the code is that shows that a website belongs to somebody: only who can open its files can read it.
 *
 *     basename(Install::codePath())  →  'install-code.php'
 */
return function (): string {
    return dirname(Config::path()) . '/install-code.php';
};
