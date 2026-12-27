<?php
namespace Collective;

/**
 * What visitors see first: what the network is, the first question of joining it (or of signing in, if nobody can join by themselves),
 * and what has been made here, just as members see it.
 *
 *     make('photo', ['title' => 'Our garden']);
 *     $html = (string) Home::guest(Page::find('/'));
 *     [substr_count($html, '<form'), str_contains($html, 'name="_step" value="title"'), str_contains($html, 'Our garden')]  →  [1, true, true]
 *     Setting::set('joining', 'invited');
 *     str_contains(Home::guest(Page::find('/')), 'action="/do/sign_in"')  →  true
 */
return function (Page $page): Html {
    $start = (string) Setting::get('start');
    $chosen = $start === '' ? null : View::at($start);
    // What the owner has chosen as the beginning, or whatever goes on here
    $view = $chosen ? new View(['bar' => false, 'heading' => true, 'size' => min(15, $chosen->size())] + $chosen->facts, $chosen->chosen + ['page' => $page->query['page'] ?? 1], '/')
        : new View(['title' => t('What people here are doing'), 'heading' => true, 'sort' => 'trending', 'display' => 'feed', 'loose' => true, 'where' => [['fills', 'empty']], 'size' => 15, 'bar' => false], ['page' => $page->query['page'] ?? 1], '/');
    $isFirst = $view->page === 1;
    return Html::join([
        $isFirst ? [Home::door(), Account::door()] : null,
        $view->find->ids(1) ? $view->show() : null,
    ]);
};
