<?php
namespace Collective;

/** Recordings and videos that play one after the other. */
return ['title' => 'Playlist', 'icon' => 'music', 'order' => 14, 'for' => ['song', 'video', 'file'],
    'show' => static fn (array $things, View $view): Html => Html::ol(['class' => 'lines card playlist', 'data-does' => 'playlist', 'data-items' => true], array_map(static function ($thing) {
        $file = File::list($thing->sound ?? $thing->video ?? $thing->file)[0] ?? null;
        return Html::li(['class' => 'line', 'data-thing' => $thing->id], $thing->picture !== '' ? Html::img(['src' => File::resized($thing->picture, 96, '1:1'), 'alt' => '', 'class' => 'thumbnail', 'loading' => 'lazy']) : Html::span(['class' => 'thumbnail'], Icon::show($thing->word()->icon)),
            Html::div(['class' => 'grow'], Html::a($thing->headline(100), ['href' => $thing->url(), 'class' => 'title']), Html::div(['class' => 'muted'], $thing->artist ?: $thing->author()->title)), $file ? Html::audio(['src' => $file['url'], 'controls' => true, 'preload' => 'none', 'aria-label' => $thing->headline()]) : null);
    }, $things))];
