<?php
/**
 * Sets up the network: open this file in a browser after uploading all files, or enter "php install.php" in a terminal.
 *
 * This file must stay readable for old versions of PHP, so that it can say what is wrong with them.
 */
if (!defined('PHP_VERSION_ID') || PHP_VERSION_ID < 80100) {
    header('HTTP/1.1 503 Service Unavailable');
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><title>PHP is too old</title><h1>The network needs PHP 8.1 or newer</h1><p>The server uses PHP ' . PHP_VERSION
        . '. You can choose a newer version in the control panel of your hosting account, under a name such as &ldquo;Select PHP Version&rdquo; or &ldquo;MultiPHP Manager&rdquo;. Then open this page again.</p>';
    exit;
}
define('NF_APP_BASE', dirname(__FILE__));
if (!is_file(NF_APP_BASE . '/runtime/bootstrap.php')) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><title>Files are missing</title><h1>Not all files are there yet</h1><p>Upload the complete program, with all folders, and then open this page again.</p>';
    exit;
}
require NF_APP_BASE . '/runtime/bootstrap.php';
require NF_APP_BASE . '/collective/start.php';
if (PHP_SAPI === 'cli') { exit(Collective\Install::terminal(array_slice($argv, 1))); }
Collective\Install::page();
