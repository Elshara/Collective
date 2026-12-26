<?php
namespace Collective;

/**
 * Writes how long a video or a sound is, the way players do it. Screen readers hear it in words.
 *
 *     (string) Time::long(75)  →  '<span aria-hidden="true">1:15</span><span class="only-heard">One minute, 15 seconds</span>'
 *     str_contains(Time::long(3725), '1:02:05')  →  true
 *     str_contains(Time::long(3600), '>One hour<')  →  true
 */
return function (int $seconds): Html {
    [$hours, $minutes, $rest] = [intdiv($seconds, 3600), intdiv($seconds, 60) % 60, $seconds % 60];
    $words = array_filter([$hours ? Text::count($hours, 'One hour', '{n} hours') : '', $minutes ? Text::count($minutes, 'One minute', '{n} minutes') : '', $rest ? Text::count($rest, 'One second', '{n} seconds') : '']);
    return Html::join([Html::span($hours ? sprintf('%d:%02d:%02d', $hours, $minutes, $rest) : sprintf('%d:%02d', $minutes, $rest), ['aria-hidden' => 'true']), Html::span(implode(', ', $words), ['class' => 'only-heard'])]);
};
