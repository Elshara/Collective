<?php
namespace Collective;

/**
 * Shows a person or a space as a card, with the button that brings people together: follow or join.
 *
 *     ada(); Person::current(ben());
 *     str_contains(Thing::portrait(ada()), 'action="/do/follow"')  →  true
 *     str_contains(Thing::portrait(make('space', ['title' => 'Gardeners'], ada())), 'action="/do/join"')  →  true
 */
return function (Thing $thing): Html {
    $isSpace = $thing->kind === 'space';
    return Html::article(['class' => 'tile person-card', 'data-thing' => $thing->id], Thing::avatar($thing), Html::h3(Html::a($thing->headline(60), ['href' => $thing->url()])),
        Html::p(['class' => 'muted small'], $isSpace ? Text::count($thing->members, 'One member', '{n} members') : "@$thing->name"),
        ($about = Text::excerpt($thing->summary !== '' ? htmlspecialchars($thing->summary, ENT_NOQUOTES) : $thing->text, 90)) !== '' ? Html::p($about, ['class' => 'small']) : null,
        Html::div(['class' => 'tile-more'], $thing->together()));
};
