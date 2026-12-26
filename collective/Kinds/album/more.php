<?php
namespace Collective;

/**
 * Shows everything in the album, and lets its owner add to it and put it in order.
 *
 *     $album = make('album', [], ada()); make('photo', ['title' => 'Our garden', 'place' => $album->id]);
 *     str_contains($album->word()->more($album), 'Our garden')  →  true
 *     Person::current(ada());
 *     $html = (string) $album->word()->more($album);
 *     [str_contains($html, "/do/publish?kind=photo&amp;place=$album->id"), str_contains($html, 'data-does="arrange"')]  →  [true, true]
 */
return function (Idea $album): Html {
    $person = Person::current();
    $holds = (array) $album->word()->holds;
    $add = [];
    foreach (Kind::used() as $name => $kind) { if (in_array($name, $holds, true) && $person->may('fill', $album) && $person->may('publish', Idea::make($name, ['place' => $album->id], $person))) { $add[] = Html::a(['href' => "/do/publish?kind=$name&place=$album->id", 'class' => 'button small-button', 'data-does' => 'ask', 'aria-label' => t('{what} in {place}', ['what' => $kind->called('New'), 'place' => $album->title])], Icon::show('plus'), $kind->called('One')); } }
    $view = new View(['kinds' => $holds, 'place' => $album->id, 'sort' => 'placed', 'display' => 'gallery', 'size' => 60, 'bar' => false, 'empty' => 'This album is still empty.', 'icon' => 'images', 'id' => 'album', 'title' => $album->title], Page::current()?->query ?? [], $album->url());
    return Html::join([$add ? Html::div(['class' => 'row'], $add) : null, Html::div(['data-does' => $person->may('edit', $album) ? 'arrange' : null, 'data-in' => $album->id], $view->show())]);
};
