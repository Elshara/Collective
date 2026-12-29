<?php
namespace Collective;

/**
 * Returns the same menus for one part of what is open: what they offer is about that.
 *
 *     $page = make('page', ['title' => 'Tea room'], olivia());
 *     $part = make('text', ['text' => 'Nine to five', 'place' => $page->id], olivia());
 *     Person::current(olivia());
 *     $menu = Menu::at($page->url())->with($part);
 *     [$menu->part === $part, $menu->in === $page->id, $menu->entry('deed:edit?step=text')['is'], Menu::at($page->url())->part]  →  [true, true, 'Nine to five', null]
 */
return function (Menu $menu, Idea $part): Menu {
    $of = clone $menu;
    [$of->part, $of->in] = [$part, (int) $menu->idea?->id];
    return $of;
};
