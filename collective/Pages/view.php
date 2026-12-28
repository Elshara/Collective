<?php
namespace Collective;

/** What there is to see: what else belongs to the page that is open and how its list is shown, and everything that somebody has built. Nothing is there that is empty. */
return ['title' => 'View', 'ask' => 'What do you want to see?', 'about' => 'Choose what you see', 'icon' => 'eye', 'pops' => true, 'opens' => true, 'show' => static function (Page $page): Html {
    $places = View::places();
    if (! $places && ! Person::current()->id) { throw new Problem(t('There is nothing at this address that visitors can see. Please sign in if you have an account here.'), '', 401); }
    $of = Menu::of($page);
    $here = Menu::here($page);
    $view = $of === '' ? null : View::at($of);
    $line = $view && $view->path[0] === '/' && ($view->facts['bar'] ?? true) ? $view->line() : null;
    $home = $of === '/' ? [] : [['title' => (string) Setting::get('name'), 'address' => '/', 'icon' => 'home', 'says' => t('the first page')]];
    $views = Menu::views($here);
    // What stands under "This page" already is not said twice
    $others = array_filter($places, static fn ($one) => ! in_array($one['address'], array_column($views, 'address'), true));
    return Menu::panel($page,
        $line && ! $line->isEmpty() ? Html::section(['class' => 'entries'], Html::h3(t('How this list is shown'), ['class' => 'group-title']), $line) : null,
        Menu::entries($views, $views ? t('This page') : ''),
        $here?->beside ? Html::details(['class' => 'more'], Html::summary(t('What is related to it')), Html::div(['class' => 'related'], $here->beside)) : null,
        Menu::entries([...$home, ...$others], $views || $line ? t('Everything else') : ''),
        $places ? null : Html::p(t('Nothing has been built yet that could be seen. As soon as there is something, it stands here.'), ['class' => 'muted']));
}];
