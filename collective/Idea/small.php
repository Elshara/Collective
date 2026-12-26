<?php
namespace Collective;

/**
 * Shows an idea as a small tile: a picture, or the sign of its kind, the title, and what it is. What holds others looks like a
 * pile.
 *
 *     $folder = make('folder', ['title' => 'Plans']); make('post', ['place' => $folder->id]);
 *     $html = (string) Idea::small($folder);
 *     [str_contains($html, 'rel="bookmark">Plans</a>'), str_contains($html, 'Folder · 1 post'), str_contains($html, 'is-pile'), str_contains($html, '#folder')]  →  [true, true, true, true]
 *     str_contains(Idea::small(make('photo', ['image' => File::add(picture(), 'a.png', ada())], ada())), '<img')  →  true
 */
return function (Idea $idea): Html {
    return Html::li(['class' => ['small-tile', $idea->word()->attaches ? 'is-pile' : ''], 'data-idea' => $idea->id],
        Html::span(['class' => 'small-picture', 'aria-hidden' => 'true'], $idea->picture === '' ? Icon::show($idea->word()->icon) : Html::img(['src' => File::resized($idea->picture, 360, '4:3'), 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async'])),
        Html::a($idea->headline(80), ['href' => $idea->url(), 'class' => 'title', 'rel' => 'bookmark']), ' ', Html::span($idea->inShort(), ['class' => 'muted']));
};
