<?php
namespace Collective;

/**
 * What can be added: something of which it is said only in the end what it is, each format, and what somebody has kept as a template. The format of the list that is
 * open comes first. What goes into the album or onto the page that is open stands in the local menu (see Menus/local/insert.php), and what the network is made of in
 * the menu "Build".
 *
 *     Person::current(ada());
 *     array_slice(array_column(Menu::at('/events')->holds('file/new'), 'title'), 0, 2)  →  ['Write something', 'Event']
 *     in_array('New page', array_column(Menu::at('/')->holds('file/new'), 'title'), true)  →  false
 *
 * Visitors find there what they may begin before they have an account.
 *
 *     Person::current(Person::guest());
 *     Menu::at('/')->holds('file/new')  →  []
 *     welcomes('post', 'publish');
 *     array_column(Menu::at('/')->holds('file/new'), 'title')  →  ['Post']
 */
return function (Menu $menu): array {
    $first = (string) $menu->kind()?->name;
    $formats = array_filter(Kind::offered(), static fn ($kind) => $kind->group !== 'building');
    // Whoever comes from the list of events probably wants to add one
    if (isset($formats[$first])) { $formats = [$first => $formats[$first]] + $formats; }
    $templates = array_map(static fn ($one) => $one['idea'] ? ['title' => $one['title'], 'icon' => (string) $one['icon'], 'says' => $one['kind']->called('One'), 'address' => '/do/build', 'sends' => ['add' => 1, 'template' => $one['name']], 'asks' => true] : null, array_values($menu->person->id ? Template::all($menu->person) : []));
    return [
        $menu->person->id ? 'page:add' : null,
        ...array_map(static fn ($kind) => "add:$kind->name", array_values($formats)),
        ...$menu->built('file/new'),
        '-', ['title' => t('From a template'), 'icon' => 'copy', 'holds' => $templates],
    ];
};
