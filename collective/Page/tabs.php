<?php
namespace Collective;

/**
 * Makes the tabs of a page: address => title, or [title, icon, count, whole title]. The one that is open is marked. The whole
 * title is for people who listen, where the short one could mean several places: "Photos" and "Photos in Rose growers".
 *
 *     $page = Page::find('/search'); $page->tabs = ['/search' => 'All', '/search?in=people' => ['People', 'user', 3]];
 *     substr_count(Page::tabs($page), 'aria-current="page"')  →  1
 *     $page->tabs = ['/roses/photos' => ['Photos', null, null, 'Photos in Rose growers']];
 *     str_contains(Page::tabs($page), '>Photos<span class="only-heard"> in Rose growers</span></a>')  →  true
 *     $page->tabs = ['/@ada/photos' => ['Photos', null, null, 'Ada’s photos']];
 *     str_contains(Page::tabs($page), '><span aria-hidden="true">Photos</span><span class="only-heard">Ada’s photos</span></a>')  →  true
 */
return function (Page $page): Html {
    $here = $page->address();
    $current = isset($page->tabs[$here]) ? $here : null;
    // Without an exact match, the longest address that fits: /ada/photos?sort=best belongs to /ada/photos
    foreach (array_keys($page->tabs) as $link) { if ($current === null || ! isset($page->tabs[$here])) { if (str_starts_with($here, $link) && strlen($link) > strlen((string) $current)) { $current = $link; } } }
    return Html::nav(['aria-label' => t('Sections')], Html::ul(['class' => 'tabs'], array_map(static function ($link, $tab) use ($current) {
        [$title, $icon, $count, $whole] = (array) $tab + ['', null, null, ''];
        $name = $whole === '' || $whole === $title ? $title : (str_starts_with($whole, $title) ? [$title, Html::span(substr($whole, strlen($title)), ['class' => 'only-heard'])] : [Html::span($title, ['aria-hidden' => 'true']), Html::span($whole, ['class' => 'only-heard'])]);
        return Html::li(Html::a(['href' => $link, 'aria-current' => (string) $link === $current ? 'page' : null], $icon ? Icon::show($icon) : null, $name, $count ? [' ', Html::span(Text::number($count), ['class' => 'muted'])] : null));
    }, array_keys($page->tabs), $page->tabs)));
};
