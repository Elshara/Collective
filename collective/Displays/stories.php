<?php
namespace Collective;

/** A row of circles, one for each person who has a story. */
return ['title' => 'Stories', 'icon' => 'circle-dashed', 'order' => 15, 'for' => ['story'],
    'show' => static function (array $things, View $view): Html {
        $people = [];
        foreach ($things as $thing) { $people[$thing->person] ??= $thing; }
        return Html::div(['class' => 'story-row', 'data-does' => 'stories', 'data-items' => true], array_map(static fn ($thing) => Html::a(['href' => $thing->url()], Thing::avatar($thing->author(), '', false), Html::span($thing->author()->title)), $people));
    }];
