<?php
namespace Collective;

/**
 * Returns the number by which "trending" is sorted: the more people react, answer and share, the higher; every half day
 * counts as much as ten times the reactions. So it needs to be calculated only when something happens. An album is as new as
 * what has been put into it last.
 *
 *     $now = 1700000000;
 *     $quiet = Idea::make('post', ['published' => $now]); $liked = Idea::make('post', ['published' => $now, 'reactions' => 20]);
 *     Idea::score($liked) > Idea::score($quiet)  →  true
 *     $old = Idea::make('post', ['published' => $now - 7 * 86400, 'reactions' => 1000]);
 *     Idea::score($old) < Idea::score($liked)  →  true
 */
return function (Idea $idea): float {
    $points = $idea->reactions + 2 * $idea->replies + 3 * $idea->shares + 2 * $idea->saves + $idea->members + $idea->views / 50;
    return round(log10(max(1, 1 + $points)) + ($idea->word()->holds ? max($idea->published, $idea->active) : $idea->published) / 43200, 6);
};
