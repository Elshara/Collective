<?php
namespace Collective;

/**
 * Returns the button for everything that can be done with an idea in a list. Visitors have none, and neither has a list
 * that only recommends something ("menus" is false).
 *
 *     $photo = make('photo', [], ada());
 *     (new View([]))->menu($photo)  →  null
 *     Person::current(ben());
 *     str_contains((new View([]))->menu($photo), "/menu/local?about=$photo->id")  →  true
 *     (new View(['menus' => false]))->menu($photo)  →  null
 */
return function (View $view, Idea $idea): ?Html {
    return Person::current()->id && ($view->facts['menus'] ?? true) ? $idea->menu() : null;
};
