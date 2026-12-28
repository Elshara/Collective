<?php
namespace Collective;

/**
 * Returns the list that somebody has built, as a person sees it: everybody finds in it what they may see. It can stand at another address
 * than its own, such as on the first page.
 *
 *     $list = make('view', ['title' => 'Red things', 'view' => ['kinds' => ['photo'], 'sort' => 'title', 'display' => 'table']], olivia());
 *     make('photo', ['title' => 'Rose']); make('photo', ['title' => 'Diary', 'audience' => 'me'], ada()); make('post');
 *     Person::current(ben()); $view = View::built($list);
 *     [$view->facts['title'], $view->count(), $view->find->view['display'], $view->path === $list->url()]  →  ['Red things', 1, 'table', true]
 *     View::built($list, ['sort' => 'newest'], '/')->path  →  '/'
 */
return function (Idea $list, array $chosen = [], string $path = ''): View {
    return new View(array_intersect_key((array) $list->view, array_flip(['kinds', 'where', 'place', 'person', 'words', 'sort', 'turn', 'display', 'group', 'size'])) + ['title' => $list->title, 'loose' => empty($list->view['kinds'])], $chosen, $path === '' ? $list->url() : $path);
};
