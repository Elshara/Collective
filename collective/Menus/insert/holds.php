<?php
namespace Collective;

/**
 * What can be put on the page that is open, or into the space, the album or the project. If there is none, it says what is missing.
 *
 *     $page = make('page', ['title' => 'Tea room'], olivia());
 *     Person::current(olivia());
 *     $insert = Menu::at($page->url())->holds('insert');
 *     [$insert[0]['group'], $insert[0]['holds'][0]['sends']]  →  ['On “Tea room”', ['add' => 1, 'onto' => 'text', 'page' => $page->id]]
 *     Menu::at('/posts')->holds('insert')[0]['isOff']  →  true
 */
return function (Menu $menu): array {
    [$page, $holder] = [$menu->canvas(), $menu->holder()];
    $on = $page ?? $holder;
    if (! $on) { return [['title' => t('No page is open on which something could stand'), 'icon' => 'info', 'says' => t('Open one that you may build on: then everything that can stand there is here.'), 'isOff' => true], '-', $menu->entry('add:page', ['title' => t('A new page')])]; }
    return [
        ['group' => $page && ! $page->id ? t('On the first page') : t($page ? 'On “{place}”' : 'In “{place}”', ['place' => $on->headline(40)]),
            'holds' => [...$page ? array_map(static fn ($name) => "insert:$name", array_keys(Kind::pieces())) : [], ...$holder ? array_map(static fn ($kind) => "add:$kind->name?place=$holder->id", array_values(Kind::offered($holder))) : []]],
        '-', $on->id ? $menu->entry('deed:attach', ['title' => t('Something that exists already'), 'icon' => 'link', 'says' => t('it stays where it is, and stands here as well')]) : null,
    ];
};
