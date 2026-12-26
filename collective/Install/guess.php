<?php
namespace Collective;

/**
 * Guesses the address of the website from the folder in which it is, or returns ''. Many hosts name folders after domains.
 *
 *     Install::guess('/home/ada/garden.example')  →  'https://garden.example'
 *     Install::guess('/home/ada/domains/garden.example/public_html')  →  'https://garden.example'
 *     Install::guess('/var/www/html')  →  ''
 */
return function (string $folder = NF_APP_BASE): string {
    foreach (array_reverse(explode('/', str_replace('\\', '/', $folder))) as $part) {
        if (preg_match('/^(?:[a-z0-9-]+\.)+[a-z]{2,}$/iD', $part)) { return 'https://' . strtolower($part); }
    }
    return '';
};
