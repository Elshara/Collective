<?php
namespace Collective;

/** Names in different sizes: the larger, the more often used. */
return ['title' => 'Cloud', 'icon' => 'cloud', 'about' => 'Names in different sizes: the more often used, the larger', 'order' => 6, 'for' => ['tag', 'term'],
    'show' => static function (array $ideas, View $view): Html {
        $counts = array_map(static fn ($idea) => $idea->members + $idea->followers, $ideas);
        $most = max(1, ...array_values($counts) ?: [1]);
        return Html::ul(['class' => 'cloud card', 'data-items' => true], array_map(static fn ($idea) => Html::li(Html::a('#' . $idea->headline(40), ['href' => $idea->url(), 'style' => 'font-size:' . round(.9 + 1.1 * log(1 + $counts[$idea->id]) / log(1 + $most), 2) . 'rem'])), $ideas));
    }];
