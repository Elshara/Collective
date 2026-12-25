<?php
namespace Collective;

/** One line for each thing. */
return ['title' => 'List', 'icon' => 'list', 'order' => 4,
    'show' => static fn (array $things, View $view): Html => Html::ul(['class' => 'lines card', 'data-items' => true], array_map(static fn ($thing) => Thing::line($thing), $things))];
