<?php
namespace Collective;

/**
 * What the network is made of: the formats first, then each kind of building block that says of itself that it stands here (see Menu/things.php), and the examples.
 *
 *     Person::current(olivia());
 *     array_column(Menu::at('/')->holds('build'), 'title')  →  ['Formats', 'Pages', 'Lists', 'Sort orders', 'Reactions', 'Buttons', 'Toolbars', 'Templates', 'Examples']
 *     Person::current(ada());
 *     array_column(Menu::at('/')->holds('build'), 'title')  →  ['Lists', 'Toolbars', 'Templates', 'Examples']
 */
return function (Menu $menu): array {
    $kinds = array_filter(Kind::building(), static fn ($kind) => $kind->menu === 'build');
    $groups = $menu->groups('build');
    return [array_shift($groups), ...array_map(static fn ($name) => "menu:build/things/$name", array_keys($kinds)), ...$groups];
};
