<?php
namespace Collective;

/**
 * Returns a title together with what the idea is and where, for a list to choose from. See context.php.
 *
 *     $space = make('space', ['title' => 'Gardeners'], ada());
 *     make('album', ['title' => 'Slugs', 'place' => $space->id], ada())->inFull()  →  'Slugs · Album · Gardeners'
 */
return function (Idea $idea, int $length = 60): string {
    return $idea->headline($length) . ' · ' . $idea->context();
};
