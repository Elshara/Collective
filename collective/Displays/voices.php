<?php
namespace Collective;

/** Who says what: a face, a name, and the words themselves. For short texts, and for what people have filled in. */
return ['title' => 'Voices', 'icon' => 'quote', 'order' => 5,
    'show' => static fn (array $ideas, View $view): Html => Html::ul(['class' => 'lines voices', 'data-items' => true], array_map(static fn ($idea) => Idea::voice($idea), Idea::warm($ideas)))];
