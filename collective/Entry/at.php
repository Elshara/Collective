<?php
namespace Collective;

/**
 * Leads to an address: "at:/events?sort=soon". What it is called has to be said besides.
 *
 *     Person::current(ada());
 *     Menu::at('/')->entry('at:/events?sort=soon', ['title' => 'What is coming up'])['address']  →  '/events?sort=soon'
 *     Menu::at('/')->entry('at:/manage/roles', ['title' => 'Roles'])  →  null
 */
return function (Menu $menu, string $path, array $given = []): ?array {
    $address = $path . ($given ? '?' . http_build_query($given, '', '&') : '');
    return str_starts_with($address, '/') && Page::opens($address) ? ['title' => $address, 'icon' => 'arrow-right', 'address' => $address, 'isHere' => $menu->of === $address] : null;
};
