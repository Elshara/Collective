<?php
namespace Collective;

/** Small cards next to each other, with a picture, a title and a few words. */
return ['title' => 'Cards', 'icon' => 'grid', 'order' => 2,
    'show' => static fn (array $things, View $view): Html => Html::div(['class' => 'cards', 'data-items' => true], array_map(static fn ($thing) => Thing::tile($thing), $things))];
