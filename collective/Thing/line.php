<?php
namespace Collective;

/**
 * Shows a thing in one line.
 *
 *     str_contains(Thing::line(make('topic', ['title' => 'Slugs!'], ada())), '>Slugs!</a>')  →  true
 */
return function (Thing $thing): Html {
    $isPerson = in_array($thing->kind, ['person', 'space'], true);
    return Html::li(['class' => 'line', 'data-thing' => $thing->id],
        $isPerson ? $thing->avatar() : ($thing->picture !== '' ? Html::img(['src' => File::resized($thing->picture, 120, '1:1'), 'alt' => '', 'class' => 'thumbnail', 'loading' => 'lazy']) : Html::span(['class' => 'thumbnail', 'aria-hidden' => 'true'], Icon::show($thing->word()->icon))),
        Html::div(['class' => 'grow'], Html::a($thing->headline(120), ['href' => $thing->url(), 'class' => 'title']),
            Html::div(['class' => 'muted'], $isPerson ? ($thing->kind === 'person' ? "@$thing->name" : ($thing->summary ?: Text::count($thing->members, 'One member', '{n} members'))) : [$thing->author()->title, ' · ', Time::show($thing->active ?: $thing->published ?: $thing->created), $thing->replies ? ' · ' . Text::count($thing->replies, 'One comment', '{n} comments') : null])));
};
