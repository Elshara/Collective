<?php
namespace Collective;

/**
 * Shows an idea in one line.
 *
 *     str_contains(Idea::line(make('topic', ['title' => 'Slugs!'], ada())), '>Slugs!</a>')  →  true
 *     $folder = make('folder', ['title' => 'Plans']); make('post', ['place' => $folder->id]);
 *     str_contains(Idea::line($folder), ' · 1 post')  →  true
 *
 * What is to be done has a box in front of it.
 *
 *     $html = (string) Idea::line(make('step', ['title' => 'Dig', 'done' => 3600]));
 *     [str_contains($html, '<li class="line is-done"'), str_contains($html, '<span class="box is-on">')]  →  [true, true]
 */
return function (Idea $idea, ?Html $menu = null): Html {
    $picture = in_array($idea->kind, ['person', 'space'], true) ? $idea->avatar() : ($idea->picture !== '' ? Html::img(['src' => File::resized($idea->picture, 120, '1:1'), 'alt' => '', 'class' => 'thumbnail', 'loading' => 'lazy']) : Html::span(['class' => 'thumbnail', 'aria-hidden' => 'true'], Icon::show($idea->word()->icon)));
    return Html::li(['class' => ['line', $idea->isDone() ? 'is-done' : null], 'data-idea' => $idea->id], $idea->box() ?? $picture,
        Html::div(['class' => 'grow'], Html::a($idea->headline(120), ['href' => $idea->url(), 'class' => 'title', 'rel' => 'bookmark']), Html::div(['class' => 'muted'], $idea->brief())), $menu);
};
