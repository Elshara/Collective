<?php
namespace Collective;

/**
 * Makes the tabs of a page: address => title, or [title, icon, count]. The one that is open is marked.
 *
 *     $page = Page::find('/search'); $page->tabs = ['/search' => 'All', '/search?in=people' => ['People', 'user', 3]];
 *     substr_count(Page::tabs($page), 'aria-current="page"')  →  1
 */
return function (Page $page): Html {
    $here = $page->address();
    $current = isset($page->tabs[$here]) ? $here : null;
    // Without an exact match, the longest address that fits: /ada/photos?sort=best belongs to /ada/photos
    foreach (array_keys($page->tabs) as $link) { if ($current === null || ! isset($page->tabs[$here])) { if (str_starts_with($here, $link) && strlen($link) > strlen((string) $current)) { $current = $link; } } }
    return Html::nav(['aria-label' => t('Sections')], Html::ul(['class' => 'tabs'], array_map(static function ($link, $tab) use ($current) {
        [$title, $icon, $count] = (array) $tab + ['', null, null];
        return Html::li(Html::a(['href' => $link, 'aria-current' => (string) $link === $current ? 'page' : null], $icon ? Icon::show($icon) : null, $title, $count ? Html::span(Text::number($count), ['class' => 'muted']) : null));
    }, array_keys($page->tabs), $page->tabs)));
};
