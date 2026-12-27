<?php
namespace Collective;

/** One idea after the other, large. */
return ['title' => 'Slides', 'icon' => 'slideshow', 'about' => 'One after the other, large', 'order' => 13, 'needs' => ['picture', 'files', 'pictures', 'video', 'file'],
    'show' => static fn (array $ideas, View $view): Html => Html::div(['class' => 'slides', 'tabindex' => '0', 'role' => 'region', 'aria-label' => t('Slides'), 'data-does' => 'slides', 'data-items' => true], array_map(static fn ($idea) => Html::figure(['class' => 'slide'],
        $idea->picture !== '' ? Html::a(['href' => $idea->url()], Html::img(['src' => File::resized($idea->picture, 1200), 'alt' => $idea->headline(), 'loading' => 'lazy'])) : null, Html::figcaption(Html::a($idea->headline(120), ['href' => $idea->url()]), ' ', Html::span($idea->author()->title, ['class' => 'muted']))), $ideas))];
