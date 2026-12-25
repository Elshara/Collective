<?php
namespace Collective;

/** One thing after the other, large. */
return ['title' => 'Slides', 'icon' => 'slideshow', 'order' => 13, 'needs' => ['picture', 'files', 'pictures', 'video', 'file'],
    'show' => static fn (array $things, View $view): Html => Html::div(['class' => 'slides', 'tabindex' => '0', 'role' => 'region', 'aria-label' => t('Slides'), 'data-does' => 'slides', 'data-items' => true], array_map(static fn ($thing) => Html::figure(['class' => 'slide'],
        $thing->picture !== '' ? Html::a(['href' => $thing->url()], Html::img(['src' => File::resized($thing->picture, 1200), 'alt' => $thing->headline(), 'loading' => 'lazy'])) : null, Html::figcaption(Html::a($thing->headline(120), ['href' => $thing->url()]), ' ', Html::span($thing->author()->title, ['class' => 'muted']))), $things))];
