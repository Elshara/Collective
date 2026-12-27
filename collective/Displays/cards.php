<?php
namespace Collective;

/** Small cards next to each other, with a picture, a title and a few words. */
return ['title' => 'Cards', 'icon' => 'grid', 'about' => 'A picture, a title and a few words, next to each other', 'order' => 2,
    'show' => static fn (array $ideas, View $view): Html => Html::div(['class' => 'cards', 'data-items' => true], array_map(static fn ($idea) => Idea::tile($idea, $view->menu($idea)), Idea::warm($ideas)))];
