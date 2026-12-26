<?php
namespace Collective;

/**
 * Returns the number by which "trending" is sorted: the more people react, answer and share, the higher; every half day
 * counts as much as ten times the reactions. So it needs to be calculated only when something happens. An album is as new as
 * what has been put into it last.
 *
 *     $now = 1700000000;
 *     $quiet = Thing::make('post', ['published' => $now]); $liked = Thing::make('post', ['published' => $now, 'reactions' => 20]);
 *     Thing::score($liked) > Thing::score($quiet)  →  true
 *     $old = Thing::make('post', ['published' => $now - 7 * 86400, 'reactions' => 1000]);
 *     Thing::score($old) < Thing::score($liked)  →  true
 */
return function (Thing $thing): float {
    $points = $thing->reactions + 2 * $thing->replies + 3 * $thing->shares + 2 * $thing->saves + $thing->members + $thing->views / 50;
    return round(log10(max(1, 1 + $points)) + ($thing->word()->holds ? max($thing->published, $thing->active) : $thing->published) / 43200, 6);
};
