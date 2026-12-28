<?php
namespace Collective;

/**
 * What visitors see first, where no page has been built for them: what the network is, and the first question of joining it, or of signing in if
 * nobody can join by themselves. Below it stands the list that the network shows first, if there is one.
 *
 *     make('photo', ['title' => 'Our garden']);
 *     $html = (string) Home::guest(Page::find('/'));
 *     [substr_count($html, '<form'), str_contains($html, 'name="_step" value="title"'), str_contains($html, 'Our garden')]  →  [1, true, false]
 *     Setting::set('start', '/photos');
 *     str_contains(Home::guest(Page::find('/')), 'Our garden')  →  true
 *     Setting::set('joining', 'invited');
 *     str_contains(Home::guest(Page::find('/')), 'action="/do/sign_in"')  →  true
 */
return function (Page $page, ?View $first = null): Html {
    $first ??= ($view = Home::first(Person::guest())) instanceof View ? $view : null;
    $view = $first ? new View(['bar' => false, 'heading' => true, 'size' => min(15, $first->size())] + $first->facts, $first->chosen + ['page' => $page->query['page'] ?? 1], '/') : null;
    return Html::join([! $view || $view->page === 1 ? [Home::door(), Account::door()] : null, $view && $view->find->ids(1) ? $view->show() : null]);
};
