<?php
namespace Collective;

/**
 * Returns whether the original of 2008 is set up instead of the new edition. Its files have to be there, and the address says
 * “edition=2008”; from then on, the settings know it.
 *
 * Examples:
 *     Install::isOriginal('2008')  →  true
 *     Install::isOriginal('new')  →  false
 *     Install::isOriginal('')  →  false
 *     Install::isOriginal('2008', '/nowhere')  →  false
 *
 *     Config::override(['edition' => '2008']);
 *     Install::isOriginal('')  →  true
 */
return function (?string $asked = null, string $root = NF_APP_BASE): bool {
    $asked ??= Input::text('edition');
    return is_file("$root/lib/index.php") && ($asked === '' ? (string) Config::get('edition') : $asked) === '2008';
};
