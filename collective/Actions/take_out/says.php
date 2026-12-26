<?php
namespace Collective;

/**
 * Says out of what: an idea can be in several.
 *
 *     $album = make('album', ['title' => 'Summer']);
 *     Actions::get('take_out')->says(make('photo', ['place' => $album->id]), [])  →  'Take it out of “Summer”'
 */
return function (Idea $idea, array $values): string {
    $holder = Idea::get((int) ($values['in'] ?? 0) ?: $idea->place);
    return $holder ? t('Take it out of “{place}”', ['place' => $holder->headline(40)]) : Actions::get('take_out')->called('Do', [], $idea);
};
