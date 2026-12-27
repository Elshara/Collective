<?php
namespace Collective;

/** Whole posts one below the other, as in a social network. */
return ['title' => 'Feed', 'icon' => 'rows-2', 'about' => 'Whole posts one below the other', 'order' => 1,
    'show' => static fn (array $ideas, View $view): Html => Html::div(['class' => 'feed', 'data-items' => true], array_map(static fn ($idea) => Idea::card($idea), Idea::warm($ideas)))];
