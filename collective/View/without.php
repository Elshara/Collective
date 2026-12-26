<?php
namespace Collective;

/**
 * Returns the same list without some kinds, because they stand somewhere else on the page.
 *
 *     $post = make('post'); make('album');
 *     $view = new View(['title' => 'Everything'], [], '/all');
 *     [$view->count(), $view->without(['album'])->count(), $view->without(['album'])->facts['title']]  →  [2, 1, 'Everything']
 *     (new View(['kinds' => ['album']]))->without(['album'])->count()  →  0
 */
return function (View $view, array $kinds): View {
    $left = array_diff((array) ($view->facts['kinds'] ?? []) ?: array_keys(Kind::used()), $kinds);
    return new View(['kinds' => array_values($left) ?: ['any']] + $view->facts, $view->chosen, $view->path, $view->person);
};
