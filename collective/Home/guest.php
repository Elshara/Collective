<?php
namespace Collective;

/**
 * What guests see first: what the network is about, how to join, and what is going on.
 *
 *     make('photo', ['title' => 'Our garden']);
 *     $html = (string) Home::guest(Page::find('/'));
 *     [str_contains($html, '/sign-up'), str_contains($html, 'Our garden')]  →  [true, true]
 */
return function (Page $page): Html {
    $name = (string) Setting::get('name');
    $about = (string) Setting::get('description');
    $new = new View(['sort' => 'trending', 'display' => 'feed', 'loose' => true, 'where' => [['fills', 'empty']], 'size' => 15, 'bar' => false], ['page' => $page->query['page'] ?? 1], '/');
    $spaces = Find::kind('space', ['sort' => 'popular'])->ideas(4);
    $people = Find::kind('person', ['sort' => 'popular', 'where' => [['avatar', 'filled']]])->ideas(6);
    if ($people) { $page->beside[] = Html::section(['class' => 'card'], Html::h2(t('People here')), Html::div(['class' => 'row'], array_map(static fn ($one) => Html::a(['href' => $one->url(), 'title' => $one->title, 'aria-label' => $one->title], Idea::avatar($one, '', false)), $people))); }
    if ($spaces) { $page->beside[] = Html::section(['class' => 'card'], Html::h2(t('Spaces')), Html::ul(['class' => 'lines'], array_map(static fn ($one) => Idea::line($one), $spaces))); }
    return Html::join([
        $new->page > 1 ? null : Html::section(['class' => 'card hero'], Html::h1($name), $about !== '' ? Html::p($about, ['class' => 'summary']) : null, Home::opening(), Html::div(['class' => 'buttons'], Setting::get('joining') === 'nobody' ? null : Html::a(t('Join'), ['href' => '/sign-up', 'class' => 'button main-button']), Html::a(t('Sign in'), ['href' => '/sign-in', 'class' => 'button']), Html::a(t('Look around'), ['href' => '/discover', 'class' => 'button plain']))),
        $new->show(),
    ]);
};
