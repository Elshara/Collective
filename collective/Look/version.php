<?php
namespace Collective;

/**
 * Returns a short text that changes when the program is updated.
 *
 *     strlen(Look::version()) > 3  →  true
 */
return function (): string {
    static $version = null;
    return $version ??= substr(md5(COLLECTIVE_VERSION . @filemtime(ROOT . '/Look') . @filemtime(ROOT . '/Scripts') . (Config::get('debug') ? time() : '')), 0, 8);
};
