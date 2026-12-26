<?php
namespace Collective;

/**
 * Sends a style sheet, a picture or a script of the program, for web servers that do not know the rules in .htaccess.
 * Returns whether the address was meant.
 *
 *     Look::serve('/photos')  →  false
 *     Look::serve('/collective/12345678/Look/../start.php')  →  false
 *     ob_start();
 *     $isSent = Look::serve('/collective/12345678/Look/base.css');
 *     $sent = ob_get_clean();
 *     [$isSent, str_contains($sent, '--accent')]  →  [true, true]
 */
return function (string $path): bool {
    if (! preg_match('@^/collective/(?:([0-9a-f]{8})/)?((?:Look|Scripts)/(?:[\w-]+/)*[\w-]+\.(css|js|svg|png|woff2))$@D', $path, $match) || ! is_file($file = ROOT . "/$match[2]")) { return false; }
    if (! headers_sent()) {
        header('Content-Type: ' . ['css' => 'text/css; charset=utf-8', 'js' => 'text/javascript; charset=utf-8', 'svg' => 'image/svg+xml', 'png' => 'image/png', 'woff2' => 'font/woff2'][$match[3]]);
        header('Cache-Control: ' . ($match[1] === '' ? 'no-cache' : 'public, max-age=31536000, immutable'));
        header('X-Content-Type-Options: nosniff');
    }
    readfile($file);
    return true;
};
