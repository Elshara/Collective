<?php
namespace Collective;

/** Small tiles with a picture, a title, and what it is. They take little room, so they can stand above something else. */
return ['title' => 'Small tiles', 'icon' => 'layout-grid', 'about' => 'A picture and a title, taking little room', 'order' => 3,
    'show' => static fn (array $ideas, View $view): Html => Html::ul(['class' => 'small-tiles', 'data-items' => true], array_map(static fn ($idea) => Idea::small($idea), Idea::warm($ideas)))];
