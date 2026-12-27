<?php
namespace Collective;

/** Only pictures. */
return ['title' => 'Pictures', 'icon' => 'images', 'about' => 'Only pictures', 'order' => 3, 'needs' => ['picture', 'files', 'pictures', 'video', 'file'],
    'show' => static fn (array $ideas, View $view): Html => Html::div(['class' => 'pictures', 'data-items' => true], array_map(static fn ($idea) => Html::div(['class' => 'picture', 'data-idea' => $idea->id], Html::a(['href' => $idea->url(), 'data-does' => 'look', 'aria-label' => $idea->headline()],
        $idea->picture !== '' ? Html::img(['src' => File::resized($idea->picture, 480, '1:1'), 'alt' => $idea->headline(), 'loading' => 'lazy', 'decoding' => 'async', 'width' => 480, 'height' => 480]) : Html::span(['class' => 'thumbnail', 'style' => 'height:100%'], Icon::show($idea->word()->icon)),
        Html::span($idea->headline(60), ['class' => 'caption', 'aria-hidden' => 'true'])), $view->menu($idea)), $ideas))];
