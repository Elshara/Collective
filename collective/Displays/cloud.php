<?php
namespace Collective;

/** Names in different sizes: the larger, the more often used. */
return ['title' => 'Cloud', 'icon' => 'cloud', 'order' => 6, 'for' => ['tag', 'term'],
    'show' => static function (array $things, View $view): Html {
        $counts = array_map(static fn ($thing) => $thing->members + $thing->followers, $things);
        $most = max(1, ...array_values($counts) ?: [1]);
        return Html::ul(['class' => 'cloud card', 'data-items' => true], array_map(static fn ($thing) => Html::li(Html::a('#' . $thing->headline(40), ['href' => $thing->url(), 'style' => 'font-size:' . round(.9 + 1.1 * log(1 + $counts[$thing->id]) / log(1 + $most), 2) . 'rem'])), $things));
    }];
