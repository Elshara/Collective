<?php
namespace Collective;

/**
 * Returns the page on which something can be put from here: the one that is open, if the person may build on it. As long as the first page is blank, it has no
 * number yet.
 *
 *     $page = make('page', ['title' => 'Tea room'], olivia());
 *     Person::current(olivia());
 *     [Menu::at($page->url())->canvas()?->title, Menu::at('/posts')->canvas()]  →  ['Tea room', null]
 *     Person::current(ada());
 *     Menu::at($page->url())->canvas()  →  null
 */
return function (Menu $menu): ?Idea {
    if (strtok($menu->of, '?#') === '/') { return Home::canvas($menu->person); }
    return $menu->idea?->kind === 'page' && $menu->person->may('fill', $menu->idea) ? $menu->idea : null;
};
