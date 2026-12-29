<?php
namespace Collective;

/**
 * Returns the short name of the one thing that somebody is on: of the idea that is meant, or of the page that is open.
 *
 *     Person::current(ada());
 *     $post = make('post', ['title' => 'Tea'], ada());
 *     [Menu::at($post->url())->thing() === "idea:$post->id", Menu::at('/photos')->with($post)->thing() === "idea:$post->id", Menu::at('/photos')->thing(), Menu::at('/search')->thing(), Menu::at('')->thing()]  →  [true, true, 'kind:photo', 'page:search', '']
 */
return function (Menu $menu): string {
    $idea = $menu->part ?? $menu->idea;
    return $idea ? "idea:$idea->id" : ($menu->of === '' ? '' : $menu->key(['address' => $menu->of]));
};
