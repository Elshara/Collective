<?php
/**
 * Lets PHP's own web server do what .htaccess does for Apache, for tests and for trying things out:
 *
 *   php -S localhost:8000 test/site/router.php
 */
$root = dirname(__DIR__, 2);
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
chdir($root);
$_SERVER['DOCUMENT_ROOT'] = $root;
if (preg_match('@^/(index|install|cron)\.php$@', $path, $match) && is_file("$root/$match[1].php")) {
    $_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = $path;
    $_SERVER['SCRIPT_FILENAME'] = $root . $path;
    require $root . $path;
    return;
}
$path = preg_replace('@^/collective/[0-9a-f]{8}/((?:Look|Scripts)/)@', '/collective/$1', $path); // as in .htaccess
$isHidden = preg_match('@(^|/)\.|\.(php\d?|phtml|phar|inc|cgi|pl|py|sh|sql|sqlite|log|ini|lock|md)($|/)|^/(lib|runtime|widgets|instances|private|xn_private|xn|tests?|build|tmp|docs|OpenSocial)(/|$)@i', $path);
if (! $isHidden && is_file($root . $path)) {
    // PHP's server does not know the types of newer files
    $types = array('webp' => 'image/webp', 'avif' => 'image/avif', 'svg' => 'image/svg+xml', 'woff2' => 'font/woff2', 'css' => 'text/css; charset=utf-8', 'js' => 'text/javascript; charset=utf-8',
            'png' => 'image/png', 'gif' => 'image/gif', 'jpg' => 'image/jpeg', 'ico' => 'image/x-icon', 'json' => 'application/json');
    header('Content-Type: ' . ($types[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? 'application/octet-stream'));
    header('Cache-Control: public, max-age=31536000');
    readfile($root . $path);
    return;
}
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = "$root/index.php";
unset($_SERVER['PATH_INFO']);
require "$root/index.php";
