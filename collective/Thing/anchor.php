<?php
namespace Collective;

/**
 * Returns an address of a thing that never changes, even if somebody gives it another title. It leads to the page of the
 * thing. Other networks and programs use it to recognise what they have already.
 *
 *     Thing::make('photo', ['id' => 25, 'title' => 'Roses'])->anchor()  →  'https://network.example/photos/25'
 *     Thing::make('person', ['id' => 3, 'name' => 'ada'])->anchor()  →  'https://network.example/people/3'
 */
return function (Thing $thing): string {
    return Request::origin() . '/' . $thing->word()->address . "/$thing->id";
};
