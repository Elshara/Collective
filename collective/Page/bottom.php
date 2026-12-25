<?php
namespace Collective;

/**
 * Makes the bar at the bottom of phones, where the thumb reaches.
 *
 *     str_contains(Page::bottom(Page::find('/')), 'popovertarget="side"')  →  true
 */
return function (Page $page): Html {
    $person = Person::current();
    $count = Notice::count($person);
    $link = static fn (string $address, string $icon, string $title, mixed ...$more) => Html::a(['href' => $address, 'aria-current' => $page->path === $address ? 'page' : null], Icon::show($icon), Html::span($title), ...$more);
    return Html::nav(['class' => 'bottom', 'aria-label' => t('Quick ways')],
        $link('/', 'home', t('Home')), $link('/discover', 'compass', t('Discover')),
        $person->id ? $link('/do/publish', 'circle-plus', t('New'), ['data-does' => 'ask']) : $link('/search', 'search', t('Search')),
        $person->id ? $link('/notices', 'bell', t('Notices'), Html::span($count ?: '', ['class' => 'count', 'data-counts' => 'notices', 'hidden' => ! $count])) : $link('/sign-in', 'log-in', t('Sign in')),
        Html::button(['type' => 'button', 'popovertarget' => 'side'], Icon::show('menu'), Html::span(t('Menu'))));
};
