<?php
namespace Collective;

/**
 * Returns the path of a settings file for OpenSSL with only what it cannot do without. Many hosts have lost the one that belongs to OpenSSL,
 * and without any, it refuses to make keys.
 *
 *     is_file(Key::config())  →  true
 */
return function (): string {
    $path = Config::volatilePath('openssl.cnf');
    $text = "[req]\ndefault_bits = 2048\ndefault_md = sha256\ndistinguished_name = name\n[name]\n";
    if (! is_file($path) || filesize($path) !== strlen($text)) { @mkdir(dirname($path), 0775, true); file_put_contents($path, $text); }
    return $path;
};
