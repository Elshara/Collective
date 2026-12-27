<?php
namespace Collective;

/** What the button "View" opens: what there is to see. How a list looks is said in the line above it, and here for the list that one comes from. */
return ['title' => 'View', 'ask' => 'What do you want to see?', 'about' => 'Choose what you see', 'icon' => 'eye', 'pops' => true, 'show' => static function (Page $page): Html {
    $of = Page::back(is_string($page->query['of'] ?? null) ? $page->query['of'] : '', '');
    $view = $of === '' ? null : View::at($of);
    $line = $view && $view->path[0] === '/' && $view->path !== '/' ? $view->line() : null;
    $places = View::places();
    return Talk::pop($page, $places ? Talk::tiles($places) : Html::p(t('There is nothing to see yet.')),
        $line && ! $line->isEmpty() ? Html::section(['class' => 'this-list'], Html::h3((string) ($view->facts['title'] ?? t('This list')), ['class' => 'group-title']), $line) : null,
        Talk::besides([t('Search') => '/search', t('Everything that there is') => '/sitemap'] + (Person::current()->id ? [t('Discover') => '/discover', t('Saved') => '/me?tab=saved'] : [])));
}];
