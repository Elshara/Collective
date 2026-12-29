<?php
namespace Collective;

/**
 * Makes the list that is pulled down from a menu, with the lists inside of it. It is worked with the arrow keys (see Scripts/pull.js), so it says to those who
 * listen what it is: a menu, with entries of which some are chosen, some are ticked, and some open another list. It holds only names; what a function does stands
 * on the page that it opens, and for what it does at once on a page of its own (see Pages/function.php).
 *
 *     Person::current(ada());
 *     $menu = Menu::at('/');
 *     $html = (string) $menu->pull($menu->tidy(['page:search', '-', ['title' => 'New', 'holds' => ['add:event']]]), 'File');
 *     [substr_count($html, 'role="menu"'), substr_count($html, 'role="menuitem"'), str_contains($html, 'aria-haspopup="menu"'), str_contains($html, 'role="separator"')]  →  [2, 3, true, true]
 *     str_contains($html, 'Everything that there is')  →  false
 *     str_contains($menu->pull([['title' => 'Dark', 'isNow' => true, 'address' => '/do/shape_me', 'sends' => ['tone' => 'dark']]], 'Look'), 'role="menuitemradio" aria-checked="true"')  →  true
 *
 * The local menu shows above its entries what it is about. Whoever listens hears it with the name of the list.
 *
 *     str_contains($menu->pull([], 'Local: Tea', 'Tea'), '<ul role="menu" aria-label="Local: Tea" class="pull"><li role="none" class="pull-about" aria-hidden="true">Tea</li>')  →  true
 */
return function (Menu $menu, array $entries, string $title, string $about = ''): Html {
    $one = static function (array|string $entry) use ($menu): Html {
        if ($entry === '-') { return Html::li(['role' => 'separator']); }
        // What is chosen, or ticked, has a tick instead of its picture
        $isOn = $entry['isNow'] ?? $entry['isOn'] ?? null;
        $icon = $isOn === null ? (string) ($entry['icon'] ?? '') : ($isOn ? 'check' : '');
        $inside = [$icon === '' ? Html::span('', ['class' => 'icon']) : Icon::show($icon), Html::span(Menu::says($entry), ['class' => 'pull-title']), Menu::waits($entry),
            // What cannot be done now says why
            ! empty($entry['isOff']) && ($entry['says'] ?? '') !== '' ? Html::small([' ', $entry['says']]) : null,
            isset($entry['keys']) ? Html::kbd($entry['keys'], ['aria-hidden' => 'true']) : null];
        $look = ['role' => isset($entry['isNow']) ? 'menuitemradio' : (isset($entry['isOn']) ? 'menuitemcheckbox' : 'menuitem'), 'aria-checked' => $isOn === null ? null : ($isOn ? 'true' : 'false'), 'aria-current' => empty($entry['isHere']) ? null : 'page',
            'tabindex' => '-1', 'class' => empty($entry['isDangerous']) ? null : 'danger', 'aria-keyshortcuts' => $entry['keys'] ?? null, 'data-key' => $menu->key($entry) ?: null];
        if (! isset($entry['holds']) && ! isset($entry['branch'])) { return Html::li(['role' => 'none'], $menu->choice($entry, $inside, $look)); }
        return Html::li(['role' => 'none'], Html::a(['href' => $entry['address'] ?? $menu->address()] + $look + ['aria-haspopup' => 'menu', 'aria-expanded' => 'false', 'data-later' => ! isset($entry['holds'])], $inside), isset($entry['holds']) ? $menu->pull($entry['holds'], $entry['title']) : null);
    };
    return Html::ul(['role' => 'menu', 'aria-label' => $title, 'class' => 'pull'], $about === '' ? null : Html::li($about, ['role' => 'none', 'class' => 'pull-about', 'aria-hidden' => 'true']), array_map($one, $entries ?: [['title' => t('There is nothing here at the moment.'), 'isOff' => true]]));
};
