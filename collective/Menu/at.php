<?php
namespace Collective;

/**
 * Finds out what is open at an address, so that the menus can follow it: the page, its idea and its list. What the person may not see is not there.
 *
 *     Person::current(ada());
 *     Menu::at(make('post', ['title' => 'Tea'], ada())->url())->idea->title  →  'Tea'
 *     [Menu::at('/posts')->list->facts['kinds'], Menu::at('/posts')->idea, Menu::at('https://example.com/')->of]  →  [['post'], null, '']
 */
return function (string $of = ''): Menu {
    $menu = new Menu(Page::back($of, ''), Person::current());
    if ($menu->of === '') { return $menu; }
    $path = rawurldecode((string) parse_url($menu->of, PHP_URL_PATH));
    parse_str((string) parse_url($menu->of, PHP_URL_QUERY), $query);
    $page = Page::find($path, $query + View::usual($path));
    try { $page?->allow(); } catch (Problem) { return $menu; }
    $menu->page = $page;
    // The first page is what somebody has made of it: a page, a list, or nothing yet
    $first = $path === '/' ? Home::first($menu->person) : null;
    $idea = $first instanceof Idea ? $first : $page?->idea;
    $menu->idea = $idea?->id && $menu->person->sees($idea) ? $idea : null;
    $menu->list = $first instanceof View ? $first : View::at($menu->of);
    return $menu;
};
