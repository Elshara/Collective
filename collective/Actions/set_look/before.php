<?php
namespace Collective;

/**
 * Returns the look as it is.
 *
 *     Setting::set('look', ['theme' => 'sky']);
 *     (Actions::get('set_look')->part('before'))([])  →  ['theme' => 'sky']
 */
return function (array $things, array $values = []): array {
    return (array) ($things ? reset($things)->look : Setting::get('look', []));
};
