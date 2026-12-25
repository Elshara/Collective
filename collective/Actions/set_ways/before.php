<?php
namespace Collective;

/**
 * Returns the menu as it is.
 *
 *     (Actions::get('set_ways')->part('before'))([])['ways'][0]['address']  →  '/'
 */
return function (array $things, array $values = []): array {
    $own = (array) Setting::get('ways', []);
    return ['ways' => $own ?: array_map(static fn ($way) => ['title' => $way[1], 'address' => $way[0], 'icon' => $way[2], 'group' => $way[3]], Page::ways())];
};
