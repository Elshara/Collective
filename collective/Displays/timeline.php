<?php
namespace Collective;

/** Things under the month to which they belong. */
return ['title' => 'Timeline', 'icon' => 'timeline', 'order' => 10,
    'show' => static function (array $things, View $view): Html {
        $months = [];
        foreach ($things as $thing) { $months[Time::date($thing->published ?: $thing->created, 'Y-m')][] = $thing; }
        return Html::join(array_map(static fn ($of) => [Html::h2(Time::date($of[0]->published ?: $of[0]->created, 'F Y'), ['class' => 'group-title']), Html::ul(['class' => 'lines card', 'data-items' => true], array_map(static fn ($thing) => Thing::line($thing), $of))], $months));
    }];
