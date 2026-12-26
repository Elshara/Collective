<?php
namespace Collective;

/**
 * Returns an address of an idea that never changes, even if somebody gives it another title. It leads to the page of the
 * idea. Other networks and programs use it to recognise what they have already.
 *
 *     Idea::make('photo', ['id' => 25, 'title' => 'Roses'])->anchor()  →  'https://network.example/photos/25'
 *     Idea::make('person', ['id' => 3, 'name' => 'ada'])->anchor()  →  'https://network.example/people/3'
 */
return function (Idea $idea): string {
    return Request::origin() . '/' . $idea->word()->address . "/$idea->id";
};
