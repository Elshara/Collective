<?php
namespace Collective;

/** Ideas under the month to which they belong. */
return ['title' => 'Timeline', 'icon' => 'timeline', 'about' => 'Under the month to which they belong', 'order' => 10,
    'show' => static function (array $ideas, View $view): Html {
        $months = [];
        foreach ($ideas as $idea) { $months[Time::date($idea->published ?: $idea->created, 'Y-m')][] = $idea; }
        return Html::join(array_map(static fn ($of) => [Html::h2(Time::date($of[0]->published ?: $of[0]->created, 'F Y'), ['class' => 'group-title']), Html::ul(['class' => 'lines card', 'data-items' => true], array_map(static fn ($idea) => Idea::line($idea), $of))], $months));
    }];
