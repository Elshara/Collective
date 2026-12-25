<?php
namespace Collective;

/** People and spaces with their picture and a button for following or joining. */
return ['title' => 'People', 'icon' => 'users', 'order' => 5, 'for' => ['person', 'space'],
    'show' => static fn (array $things, View $view): Html => Html::div(['class' => 'cards', 'data-items' => true], array_map(static fn ($thing) => Thing::portrait($thing), Thing::warm($things)))];
