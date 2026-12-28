<?php
namespace Collective;

/**
 * Returns the page at the beginning of the network for somebody who wants to put something on it: the one that stands there already, or a new
 * one that is not kept yet. Null if they may not build there, if a list stands there, or if somebody else is building it just now.
 *
 *     [Home::canvas(ada()), Home::canvas(olivia())->title, Home::canvas(olivia())->id]  →  [null, (string) Setting::get('name'), 0]
 *     $page = make('page', ['title' => 'Welcome', 'state' => 'draft'], olivia()); Setting::set('start', $page->url());
 *     [Home::canvas(olivia()) === $page, Home::canvas(cora())]  →  [true, null]
 *     $page->state = 'public'; $page->save();
 *     [Home::canvas(cora()) === $page, Home::canvas(ada())]  →  [true, null]
 *     Setting::set('start', '/photos');
 *     Home::canvas(olivia())  →  null
 */
return function (Person $person): ?Idea {
    $first = Home::first($person);
    if ($first) { return $first instanceof Idea && $first->kind === 'page' && $person->may('fill', $first) ? $first : null; }
    if (! $person->may('configure') || ! $person->may('publish', 'page') || Home::begun()) { return null; }
    return Idea::make('page', ['title' => (string) Setting::get('name'), 'text' => '', 'state' => 'draft'], $person);
};
