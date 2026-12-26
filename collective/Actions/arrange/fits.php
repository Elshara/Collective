<?php
namespace Collective;

/**
 * Only things in an album, a course or a collection have an order made by hand.
 *
 *     $album = make('album', [], ada()); $photo = make('photo', ['place' => $album->id], ben());
 *     [Action::fits(Actions::get('arrange'), $photo, ada()), Action::fits(Actions::get('arrange'), $photo, ben()), Action::fits(Actions::get('arrange'), make('photo'), ada())]  →  [true, false, false]
 */
return function (Thing $thing, Person $person): bool {
    $in = (int) Input::text('in');
    $holder = $in || $thing->place ? Thing::get($in ?: $thing->place) : null;
    return $holder && ($holder->word()->holds || $holder->word()->collects_links || $in) && $person->id && $person->may('edit', $holder);
};
