<?php
namespace Collective;

/**
 * Returns where something new belongs that is added from here: into the space, the album or the project that is open or meant, if the person may put something there.
 *
 *     $album = make('album', ['title' => 'Summer'], ada());
 *     Person::current(ada());
 *     [Menu::at($album->url())->holder()?->title, Menu::at('/albums')->holder()]  →  ['Summer', null]
 *     Person::current(ben());
 *     Menu::at($album->url())->holder()  →  null
 */
return function (Menu $menu): ?Idea {
    $place = $menu->part ?? $menu->idea;
    if (! $menu->person->id || ! $place || $place instanceof Person || $place->word()->group === 'building') { return null; }
    return ($place->word()->holds || $place instanceof Space) && $menu->person->may('fill', $place) ? $place : null;
};
