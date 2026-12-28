<?php
namespace Collective;

/**
 * A button on a page. Whoever builds the page and does not see it as others do is told why.
 *
 *     $page = make('page', [], olivia()); $join = make('action', ['title' => 'Join us', 'does' => 'open', 'opens' => 'page:sign_up', 'place' => $page->id], olivia());
 *     $shown = static function (Person $person) use ($join) { Person::current($person); return (string) Idea::asPart($join); };
 *     [str_contains($shown(Person::guest()), 'href="/sign-up"'), $shown(ben()), str_contains($shown(olivia()), 'Only visitors see it.')]  →  [true, '', true]
 */
return static function (Idea $button): Html {
    $page = Idea::get($button->place);
    $shown = Button::show($button, $page, ['isAlone' => true]);
    if (! $shown->isEmpty() || ! Person::current()->may('edit', $button)) { return $shown; }
    return Html::p(['class' => 'unseen'], Html::span([Icon::show('eye-off'), Html::span($button->title)], ['class' => 'button', 'aria-disabled' => 'true']), ' ', Html::small(Button::why($button, $page), ['class' => 'muted']));
};
