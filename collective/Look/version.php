<?php
namespace Collective;

/**
 * Returns a short text that changes when the program is updated. While you work on styles and scripts, switch on 'debug'
 * in the configuration: then it changes every time.
 *
 *     strlen(Look::version()) > 3  →  true
 */
return function (): string {
    static $version = null;
    return $version ??= substr(md5(COLLECTIVE_VERSION . implode(' ', array_map('filemtime', glob(ROOT . '/{Look,Scripts,Scripts/*}', GLOB_BRACE | GLOB_ONLYDIR))) . (Config::get('debug') ? time() : '')), 0, 8);
};
