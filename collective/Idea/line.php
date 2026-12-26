<?php
namespace Collective;

/**
 * Shows an idea in one line.
 *
 *     str_contains(Idea::line(make('topic', ['title' => 'Slugs!'], ada())), '>Slugs!</a>')  →  true
 *     $folder = make('folder', ['title' => 'Plans']); make('post', ['place' => $folder->id]);
 *     str_contains(Idea::line($folder), ' · 1 post')  →  true
 */
return function (Idea $idea, ?Html $menu = null): Html {
    $isPerson = in_array($idea->kind, ['person', 'space'], true);
    return Html::li(['class' => 'line', 'data-idea' => $idea->id],
        $isPerson ? $idea->avatar() : ($idea->picture !== '' ? Html::img(['src' => File::resized($idea->picture, 120, '1:1'), 'alt' => '', 'class' => 'thumbnail', 'loading' => 'lazy']) : Html::span(['class' => 'thumbnail', 'aria-hidden' => 'true'], Icon::show($idea->word()->icon))),
        Html::div(['class' => 'grow'], Html::a($idea->headline(120), ['href' => $idea->url(), 'class' => 'title', 'rel' => 'bookmark']),
            Html::div(['class' => 'muted'], $isPerson ? ($idea->kind === 'person' ? "@$idea->name" : ($idea->summary ?: Text::count($idea->members, 'One member', '{n} members'))) : [$idea->author()->title, ' · ', Time::show($idea->active ?: $idea->published ?: $idea->created), $idea->word()->attaches && ($many = Kind::amount($idea->tally())) !== '' ? " · $many" : null, $idea->replies ? ' · ' . Actions::get('reply')->called('count', ['n' => $idea->replies], $idea) : null])), $menu);
};
