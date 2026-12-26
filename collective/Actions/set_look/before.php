<?php
namespace Collective;

/**
 * Returns the look as it is.
 *
 *     Setting::set('look', ['theme' => 'sky']);
 *     (Actions::get('set_look')->part('before'))([])  →  ['theme' => 'sky']
 */
return function (array $ideas, array $values = []): array {
    return (array) ($ideas ? reset($ideas)->look : Setting::get('look', []));
};
