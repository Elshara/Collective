<?php
namespace Collective;

/**
 * Returns the idea that somebody is looking at when they open the menu: that of the page, or at the beginning of the network the page or the
 * list that stands there. What they may not see is none.
 *
 *     $page = make('page', ['title' => 'Welcome', 'audience' => 'members'], olivia()); Setting::set('start', $page->url());
 *     $of = static fn (string $address) => Menu::about(new Page(Pages::get('add'), '/add', [], ['of' => $address]))?->id;
 *     Person::current(ada());
 *     [$of('/') === $page->id, $of($page->url() . '#idea-5') === $page->id, $of('/@ada') === ada()->id, $of('/photos'), $of('')]  →  [true, true, true, null, null]
 *     Person::current(Person::guest());
 *     [$of('/'), $of($page->url())]  →  [null, null]
 */
return function (Page $page): ?Idea {
    $of = Menu::of($page);
    if ($of === '') { return null; }
    $path = rawurldecode((string) parse_url($of, PHP_URL_PATH));
    $idea = $path === '/' ? Home::first(Person::current()) : Page::find($path)?->idea;
    return $idea instanceof Idea && $idea->id && Person::current()->sees($idea) ? $idea : null;
};
