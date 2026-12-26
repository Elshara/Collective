<?php
namespace Collective;

/** People and spaces with their picture and a button for following or joining. */
return ['title' => 'People', 'icon' => 'users', 'order' => 5, 'for' => ['person', 'space'],
    'show' => static fn (array $ideas, View $view): Html => Html::div(['class' => 'cards', 'data-items' => true], array_map(static fn ($idea) => Idea::portrait($idea), Idea::warm($ideas)))];
