<?php
namespace Collective;

/** Whole posts one below the other, as in a social network. */
return ['title' => 'Feed', 'icon' => 'rows-2', 'order' => 1,
    'show' => static fn (array $things, View $view): Html => Html::div(['class' => 'feed', 'data-items' => true], array_map(static fn ($thing) => Thing::card($thing), Thing::warm($things)))];
