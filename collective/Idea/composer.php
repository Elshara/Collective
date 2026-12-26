<?php
namespace Collective;

/**
 * Makes the field for posting something new, with one button for each kind of content.
 *
 *     Idea::composer()->isEmpty()  →  true
 *     Person::current(ada());
 *     $html = (string) Idea::composer();
 *     [str_contains($html, 'action="/do/publish"'), str_contains($html, 'href="/do/publish?kind=photo"')]  →  [true, true]
 *     $space = make('space', ['title' => 'Readers', 'offers' => ['article']], ada());
 *     str_contains(Idea::composer($space), "href=\"/do/publish?kind=article&amp;place=$space->id\"")  →  true
 *     $album = make('album', [], ada());
 *     [str_contains(Idea::composer($album), "href=\"/do/attach?about=$album->id\""), str_contains(Idea::composer($space), '/do/attach')]  →  [true, false]
 */
return function (?Idea $place = null): Html {
    $person = Person::current();
    if (! $person->id || $place && ! $person->may('fill', $place)) { return Html::raw(''); }
    $kinds = array_filter(Kind::used($place), static fn ($kind) => $person->may('publish', Idea::make($kind->name, ['place' => (int) $place?->id], $person)));
    if (! $kinds) { return Html::raw(''); }
    $first = isset($kinds['post']) ? 'post' : '';
    $ways = Kind::ways($place, '', $first);
    if ($first === '') { return Html::section(['class' => 'card composer'], Html::h2(t('Something new'), ['class' => 'only-heard']), $ways); }
    return Html::section(['class' => 'card', 'aria-label' => t('Something new')], Html::details(['class' => 'composer', 'data-does' => 'composer'],
        Html::summary(Idea::avatar($person, '', false), Html::span(t('What is on your mind?'), ['class' => 'composer-hint'])),
        Action::form(Actions::get('publish'), [], ['kind' => 'post', 'place' => (int) $place?->id ?: null], [], ['class' => '', 'puts' => ! $place || $place instanceof Space || $place instanceof Person ? '#list [data-items]' : null, 'button' => 'Post'])), $ways);
};
