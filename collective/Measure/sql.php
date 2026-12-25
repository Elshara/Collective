<?php
namespace Collective;

/**
 * Returns what the database sorts by for a measure that somebody has made of weights: what counts how much, and after how
 * many hours it counts only half.
 *
 *     Measure::sql(new Word('Measures', 'x', ['weights' => ['replies' => 3, 'views' => 0.1, 'passwords' => 9]]))  →  '(3 * t.replies + 0.1 * t.views)'
 *     Measure::sql(new Word('Measures', 'x', ['weights' => ['replies' => 3], 'fades' => 24]))  →  '(3 * t.replies) / (1 + ({now} - t.published) / 86400.0)'
 *     Measure::sql(Measures::get('newest'))  →  't.published'
 */
return function (Word $measure): string {
    if (! $measure->weights) { return (string) $measure->sql; }
    $parts = [];
    foreach ((array) $measure->weights as $name => $weight) {
        if (in_array($name, ['replies', 'reactions', 'shares', 'saves', 'views', 'followers', 'members', 'rating'], true) && is_numeric($weight) && (float) $weight !== 0.0) { $parts[] = (0 + $weight) . ' * ' . ($name === 'rating' ? 'COALESCE(t.rating, 0)' : "t.$name"); }
    }
    $sum = '(' . (implode(' + ', $parts) ?: '0') . ')';
    return is_numeric($measure->fades) && $measure->fades > 0 ? "$sum / (1 + ({now} - t.published) / " . number_format(3600 * $measure->fades, 1, '.', '') . ')' : $sum;
};
