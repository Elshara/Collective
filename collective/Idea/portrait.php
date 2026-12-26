<?php
namespace Collective;

/**
 * Shows a person or a space as a card, with the button that brings people together: follow or join.
 *
 *     ada(); Person::current(ben());
 *     str_contains(Idea::portrait(ada()), 'action="/do/follow"')  →  true
 *     str_contains(Idea::portrait(make('space', ['title' => 'Gardeners'], ada())), 'action="/do/join"')  →  true
 */
return function (Idea $idea, ?Html $menu = null): Html {
    $isSpace = $idea->kind === 'space';
    return Html::article(['class' => 'tile person-card', 'data-idea' => $idea->id], Idea::avatar($idea), Html::h3(Html::a($idea->headline(60), ['href' => $idea->url(), 'rel' => 'bookmark'])),
        Html::p(['class' => 'muted small'], $isSpace ? Text::count($idea->members, 'One member', '{n} members') : "@$idea->name"),
        ($about = Text::excerpt($idea->summary !== '' ? htmlspecialchars($idea->summary, ENT_NOQUOTES) : $idea->text, 90)) !== '' ? Html::p($about, ['class' => 'small']) : null,
        Html::div(['class' => 'tile-more'], $idea->together(), $menu));
};
