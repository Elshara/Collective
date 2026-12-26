<?php
namespace Collective;

/**
 * Returns the code from the file, which it makes if there is none.
 *
 *     $code = Install::code();
 *     [strlen($code), Install::code() === $code, str_contains(file_get_contents(Install::codePath()), $code)]  →  [10, true, true]
 *     unlink(Install::codePath());
 */
return function (): string {
    $path = Install::codePath();
    if (is_file($path) && preg_match('/Code: (\w{10})/', (string) file_get_contents($path), $match)) { return $match[1]; }
    $code = bin2hex(random_bytes(5));
    file_put_contents($path, "<?php // Code: $code\n// Enter this code on the page with which you set up the network. This file is removed when the network is there.\n");
    return $code;
};
