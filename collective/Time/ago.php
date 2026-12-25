<?php
namespace Collective;

/**
 * Says how long ago something was, or how long it will take.
 *
 *     Time::ago(1000, 1000)  →  'just now'
 *     Time::ago(1000, 1000 + 90)  →  'a minute ago'
 *     Time::ago(1000, 1000 + 7300)  →  '2 hours ago'
 *     Time::ago(0, 3 * 86400)  →  '3 days ago'
 *     Time::ago(7300, 0)  →  'in 2 hours'
 *     Time::ago(0, 40 * 86400)  →  '1 January 1970'
 */
return function (int $time, ?int $now = null): string {
    $seconds = ($now ?? time()) - $time;
    $isPast = $seconds >= 0;
    $seconds = abs($seconds);
    if ($seconds < 45) { return t($isPast ? 'just now' : 'in a moment'); }
    foreach ([[5400, 60, 'a minute ago', '{n} minutes ago', 'in a minute', 'in {n} minutes'],
              [129600, 3600, 'an hour ago', '{n} hours ago', 'in an hour', 'in {n} hours'],
              [2592000, 86400, 'yesterday', '{n} days ago', 'tomorrow', 'in {n} days']] as [$limit, $size, $one, $many, $soon, $later]) {
        if ($seconds < $limit) { $n = max(1, (int) floor($seconds / $size)); return $isPast ? Text::count($n, $one, $many) : Text::count($n, $soon, $later); }
    }
    return Time::date($time, t('j F Y'));
};
