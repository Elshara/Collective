<?php
namespace Collective;

/**
 * What can stand on the page that is open, or in the album, the space or the toolbar that one is on: something new of each kind, and what exists already.
 *
 *     Person::current(olivia());
 *     $page = make('page', ['title' => 'Rules', 'state' => 'public'], olivia());
 *     array_column(Menu::at($page->url())->holds('local/insert'), 'title')  →  ['Text', 'List', 'Button', 'Toolbar', 'Something that exists already']
 *     Menu::at('/photos')->holds('local/insert')  →  []
 *     $album = make('album', ['title' => 'Summer'], olivia());
 *     $menu = Menu::at('/albums')->with($album);
 *     str_ends_with($menu->holds('local/insert')[0]['address'], "place=$album->id")  →  true
 */
return function (Menu $menu): array {
    [$page, $holder] = [$menu->canvas(), $menu->holder()];
    // On a part of a page, what is new stands on the same page
    if ($page && $menu->part && ! isset($page->ranks()[$menu->part->id])) { $page = null; }
    $on = $holder ?? $page;
    return [
        ...$page ? array_map(static fn ($name) => "insert:$name", array_keys(Kind::pieces())) : [],
        '-', ...$holder ? array_map(static fn ($kind) => "add:$kind->name?place=$holder->id", array_values(Kind::offered($holder))) : [],
        '-', $on?->id && $on->id === ($menu->part ?? $menu->idea)?->id ? $menu->entry('deed:attach', ['title' => t('Something that exists already'), 'icon' => 'link']) : null,
        'deed:put_in',
    ];
};
