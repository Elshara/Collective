<?php
namespace Collective;

/**
 * Shows a list on a page: its name, and the first of what is in it. What does not fit is on the page of the list itself. An empty list is
 * only there for whoever can change it.
 *
 *     $page = make('page', ['title' => 'Welcome'], olivia()); $list = make('view', ['title' => 'Red things', 'view' => ['kinds' => ['photo'], 'size' => 1], 'place' => $page->id], olivia());
 *     $show = static fn (Person $person) => Person::current($person) ? (string) Kinds::get('view')->asPart($list) : '';
 *     [$show(ben()), str_contains($show(olivia()), 'There is nothing here yet.')]  →  ['', true]
 *     make('photo', ['title' => 'Rose']); make('photo', ['title' => 'Cherry']);
 *     $html = $show(ben());
 *     [str_contains($html, '>Red things</h2>'), str_contains($html, 'Show all 2'), str_contains($html, "href=\"{$list->url()}\"")]  →  [true, true, true]
 */
return function (Idea $list): Html {
    $built = View::built($list);
    $view = new View(['heading' => true, 'bar' => false, 'id' => "-$list->id", 'all' => $list->url()] + $built->facts, [], $list->url());
    return $view->find->ids(1) || Person::current()->may('edit', $list) ? $view->show() : Html::raw('');
};
