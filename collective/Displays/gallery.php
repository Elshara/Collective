<?php
namespace Collective;

/** Only pictures. */
return ['title' => 'Pictures', 'icon' => 'images', 'order' => 3, 'needs' => ['picture', 'files', 'pictures', 'video', 'file'],
    'show' => static fn (array $things, View $view): Html => Html::div(['class' => 'pictures', 'data-items' => true], array_map(static fn ($thing) => Html::a(['href' => $thing->url(), 'data-does' => 'look', 'data-id' => $thing->id, 'aria-label' => $thing->headline()],
        $thing->picture !== '' ? Html::img(['src' => File::resized($thing->picture, 480, '1:1'), 'alt' => $thing->headline(), 'loading' => 'lazy', 'decoding' => 'async', 'width' => 480, 'height' => 480]) : Html::span(['class' => 'thumbnail', 'style' => 'height:100%'], Icon::show($thing->word()->icon)),
        Html::span($thing->headline(60), ['class' => 'caption', 'aria-hidden' => 'true'])), $things))];
