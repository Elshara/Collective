<?php
/**
 * Answers every request that is not for a file.
 *
 * This file must stay readable for old versions of PHP, so that it can say what is wrong with them.
 */
if (!defined('PHP_VERSION_ID') || PHP_VERSION_ID < 80100) {
    header('HTTP/1.1 503 Service Unavailable');
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><title>PHP is too old</title><h1>This website needs PHP 8.1 or newer</h1><p>The server uses PHP ' . PHP_VERSION
        . '. You can choose a newer version in the control panel of your hosting account, under a name such as &ldquo;Select PHP Version&rdquo; or &ldquo;MultiPHP Manager&rdquo;.</p>';
    exit;
}
define('NF_APP_BASE', dirname(__FILE__));
require NF_APP_BASE . '/runtime/bootstrap.php';
Collective_Front::run();
