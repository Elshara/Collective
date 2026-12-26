<?php
/**
 * Starts what everything stands on: configuration, database, sessions, mail and files, in runtime/Collective/.
 *
 * The edition of 2008, in lib/ and widgets/, was written for Ning's hosted platform. Where that edition is present, two
 * more folders take the place of the platform:
 *
 *   runtime/WWF/         page dispatching: W_* and NF_* classes
 *   runtime/XN/, XNC/    content, profiles, messages, cache, jobs...: XN_* and XNC_* classes
 */
if (defined('COLLECTIVE_VERSION')) { return; }
define('COLLECTIVE_VERSION', '4.0.0');
if (! defined('XN_PHP_START_TIME')) { define('XN_PHP_START_TIME', $_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true)); }
if (! defined('NF_APP_BASE')) { define('NF_APP_BASE', dirname(__DIR__)); }
if (! defined('XN_INCLUDE_PREFIX')) { define('XN_INCLUDE_PREFIX', __DIR__); }

spl_autoload_register(static function ($class) {
    if (strncmp($class, 'Collective_', 11) === 0) {
        $file = __DIR__ . '/Collective/' . substr($class, 11) . '.php';
    } elseif (strncmp($class, 'XN_', 3) === 0) {
        // PHP class names are case-insensitive but file names are not; the application writes both XN_AtomHelper and XN_Atomhelper
        $file = __DIR__ . '/XN/' . ($class === 'XN_Atomhelper' ? 'XN_AtomHelper' : $class) . '.php';
    } elseif (strncmp($class, 'W_', 2) === 0 || strncmp($class, 'NF', 2) === 0) {
        $file = __DIR__ . '/WWF/lib/' . $class . '.php';
    } elseif (strncmp($class, 'XNC_', 4) === 0) {
        $file = __DIR__ . '/XNC/' . substr($class, 4) . '.php';
    } elseif (strncmp($class, 'XG_', 3) === 0) {
        // The application includes these itself, but now and then forgets it
        $file = NF_APP_BASE . '/lib/' . $class . '.php';
    } elseif (preg_match('/^([A-Z][a-z]+)_[A-Z]\w*$/', $class, $match)) {
        // The same goes for the helpers of the widgets: Events_EventHelper is widgets/events/lib/helpers/Events_EventHelper.php
        $folder = NF_APP_BASE . '/widgets/' . strtolower($match[1]) . '/lib/';
        $file = is_file($folder . 'helpers/' . $class . '.php') ? $folder . 'helpers/' . $class . '.php' : $folder . $class . '.php';
    } else {
        return;
    }
    if (is_file($file)) { require_once $file; }
});

if (is_file(__DIR__ . '/functions.php')) { require_once __DIR__ . '/functions.php'; } // only the edition of 2008 needs them
Collective_Errors::start();

if (function_exists('mb_internal_encoding')) { mb_internal_encoding('UTF-8'); }
// The application stores and compares times in UTC and applies the network's own time zone when displaying them
date_default_timezone_set('UTC');
ini_set('arg_separator.output', '&');
