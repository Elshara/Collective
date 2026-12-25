<?php
/**
 * Starts the platform the application runs on.
 *
 * The application in lib/ and widgets/ was written for Ning's hosted platform, which supplied the
 * content store, accounts, sessions, messaging, file storage and page dispatching. This directory
 * replaces that platform with plain PHP and one MySQL/MariaDB database, so that the application runs
 * on ordinary shared hosting:
 *
 *   runtime/WWF/         page dispatching: W_* and NF_* classes
 *   runtime/XN/          content, profiles, messages, cache, jobs...: XN_* and XNC_* classes
 *   runtime/Collective/  what those are built on: configuration, database, sessions, mail, files, SEO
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

require_once __DIR__ . '/functions.php';
Collective_Errors::start();

mb_internal_encoding('UTF-8');
// The application stores and compares times in UTC and applies the network's own time zone when displaying them
date_default_timezone_set('UTC');
ini_set('arg_separator.output', '&');
