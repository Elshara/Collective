<?php
namespace Collective;

/**
 * Returns what else can be seen from a page, as entries for the menu: where it belongs, and its other views. The one that is open says so.
 *
 *     $page = new Page(Pages::get('person'), '/@ada/photos'); $page->trail = ['/people' => 'People']; $page->views = ['/@ada' => 'Everything', '/@ada/photos' => ['Photos', 'image', 12, 'Ada’s photos']];
 *     array_column(Menu::views($page), 'title')  →  ['People', 'Everything', 'Ada’s photos']
 *     array_column(Menu::views($page), 'isNow', 'address')  →  ['/people' => false, '/@ada' => false, '/@ada/photos' => true]
 *     Menu::views(null)  →  []
 */
return function (?Page $here): array {
    if (! $here) { return []; }
    $address = $here->address();
    // Without an exact match, it is the longest address that fits: /@ada/photos?sort=best belongs to /@ada/photos
    $now = isset($here->views[$address]) ? $address : '';
    if ($now === '') { foreach (array_keys($here->views) as $one) { if (str_starts_with($address, (string) $one) && strlen((string) $one) > strlen($now)) { $now = (string) $one; } } }
    $entries = [];
    foreach ($here->trail as $one => $title) { $entries[] = ['title' => ((array) $title)[0], 'address' => (string) $one, 'icon' => 'arrow-up', 'says' => t('what this belongs to'), 'isNow' => false]; }
    foreach ($here->views as $one => $view) {
        [$title, $icon, $count, $whole] = (array) $view + ['', null, null, ''];
        $isNow = (string) $one === $now;
        $entries[] = ['title' => $whole ?: $title, 'address' => (string) $one, 'icon' => $icon ?? 'eye', 'says' => $isNow ? t('you see it now') : ($count ? Text::number($count) : ''), 'isNow' => $isNow];
    }
    return $entries;
};
