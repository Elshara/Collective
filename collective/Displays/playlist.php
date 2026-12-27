<?php
namespace Collective;

/** Recordings and videos that play one after the other. */
return ['title' => 'Playlist', 'icon' => 'music', 'about' => 'Recordings and videos that play one after the other', 'order' => 14, 'for' => ['song', 'video', 'file'],
    'show' => static fn (array $ideas, View $view): Html => Html::ol(['class' => 'lines card playlist', 'data-does' => 'playlist', 'data-items' => true], array_map(static function ($idea) use ($view) {
        $file = File::list($idea->sound ?? $idea->video ?? $idea->file)[0] ?? null;
        return Html::li(['class' => 'line', 'data-idea' => $idea->id], $idea->picture !== '' ? Html::img(['src' => File::resized($idea->picture, 96, '1:1'), 'alt' => '', 'class' => 'thumbnail', 'loading' => 'lazy']) : Html::span(['class' => 'thumbnail'], Icon::show($idea->word()->icon)),
            Html::div(['class' => 'grow'], Html::a($idea->headline(100), ['href' => $idea->url(), 'class' => 'title', 'rel' => 'bookmark']), Html::div(['class' => 'muted'], $idea->artist ?: $idea->author()->title)), $file ? Html::audio(['src' => $file['url'], 'controls' => true, 'preload' => 'none', 'aria-label' => $idea->headline()]) : null, $view->menu($idea));
    }, $ideas))];
