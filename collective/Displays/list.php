<?php
namespace Collective;

/** One line for each idea. */
return ['title' => 'List', 'icon' => 'list', 'about' => 'One line for each', 'order' => 4,
    'show' => static fn (array $ideas, View $view): Html => Html::ul(['class' => 'lines card', 'data-items' => true], array_map(static fn ($idea) => Idea::line($idea, $view->menu($idea)), Idea::warm($ideas)))];
