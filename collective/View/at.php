<?php
namespace Collective;

/**
 * Opens the list at an address as somebody sees it, or returns null if there is none for them.
 *
 *     Person::current(ada());
 *     [View::at('/photos?sort=best')->find->view['sort'], View::at('/settings'), View::at('/manage/system'), View::at('https://example.com/')]  →  ['best', null, null, null]
 */
return function (string $address): ?View {
    if (! str_starts_with($address, '/') || str_starts_with($address, '//')) { return null; }
    parse_str((string) parse_url($address, PHP_URL_QUERY), $query);
    $path = rawurldecode((string) parse_url($address, PHP_URL_PATH));
    $page = Page::find($path, $query ?: View::usual($path));
    if (! $page || $page->of || ! $page->word->can('view')) { return null; }
    try { $page->allow(); return $page->view(); } catch (Problem) { return null; }
};
