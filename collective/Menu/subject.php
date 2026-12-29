<?php
namespace Collective;

/**
 * Says in a few words what the local menu is about: the idea that is meant, the list that is open, or the page itself.
 *
 *     Person::current(ada());
 *     $post = make('post', ['title' => 'Tea'], ada());
 *     [Menu::at('/photos')->with($post)->subject(), Menu::at($post->url())->subject(), Menu::at('/photos')->subject(), Menu::at('/search')->subject(), Menu::at('')->subject()]  →  ['Tea', 'Tea', 'Photos', 'Search', '']
 */
return function (Menu $menu): string {
    $idea = $menu->part ?? $menu->idea;
    return $idea ? $idea->headline(60) : (string) (($menu->list?->facts['title'] ?? '') ?: t((string) $menu->page?->word->title));
};
