<?php
namespace Collective;

/**
 * Makes the button for something new of a kind, in a place or on the page of the person. Whoever may not post it gets none.
 *
 *     Person::current(ada());
 *     str_contains(Kind::button(Kinds::get('photo')), 'href="/do/publish?kind=photo"')  →  true
 *     $space = make('space', ['title' => 'Gardeners'], ada());
 *     $html = (string) Kind::button(Kinds::get('photo'), $space);
 *     [str_contains($html, "/do/publish?kind=photo&amp;place=$space->id"), str_contains($html, 'aria-label="New photo in Gardeners"')]  →  [true, true]
 *     [str_contains(Kind::button(Kinds::get('photo'), ada()), 'place='), Kind::button(Kinds::get('photo'), ben())->isEmpty()]  →  [false, true]
 *     Person::current(Person::guest());
 *     Kind::button(Kinds::get('photo'))->isEmpty()  →  true
 */
return function (Word $kind, ?Idea $place = null): Html {
    $person = Person::current();
    if ($place && ! $person->may('fill', $place)) { return Html::raw(''); }
    if ($place instanceof Person) { $place = null; } // what is on somebody's page is in no other place
    if (! $person->may('publish', Idea::make($kind->name, ['place' => (int) $place?->id], $person))) { return Html::raw(''); }
    return Html::a(['href' => "/do/publish?kind=$kind->name" . ($place ? "&place=$place->id" : ''), 'class' => 'button main-button', 'data-does' => 'ask', 'aria-label' => $place ? t('{what} in {place}', ['what' => $kind->called('New'), 'place' => $place->title]) : null], Icon::show('plus'), $kind->called('New'));
};
