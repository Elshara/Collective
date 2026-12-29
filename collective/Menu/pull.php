<?php
namespace Collective;

/**
 * Makes the list that is pulled down from a menu, with the lists inside of it. It is worked with the arrow keys (see Scripts/pull.js), so it says to those who
 * listen what it is: a menu, with entries of which some are chosen, some are ticked, and some open another list.
 *
 *     Person::current(ada());
 *     $menu = Menu::at('/');
 *     $html = (string) $menu->pull($menu->tidy(['page:search', '-', ['title' => 'New', 'holds' => ['add:event']]]), 'File');
 *     [substr_count($html, 'role="menu"'), substr_count($html, 'role="menuitem"'), str_contains($html, 'aria-haspopup="menu"'), str_contains($html, 'role="separator"')]  →  [2, 3, true, true]
 *     str_contains($menu->pull([['title' => 'Dark', 'isNow' => true, 'address' => '/do/shape_me', 'sends' => ['tone' => 'dark']]], 'Look'), 'role="menuitemradio" aria-checked="true"')  →  true
 */
return function (Menu $menu, array $entries, string $title): Html {
    $one = static function (array|string $entry) use (&$one, $menu): Html {
        if ($entry === '-') { return Html::li(['role' => 'separator']); }
        if (isset($entry['group'])) { return Html::li(['role' => 'none'], Html::span($entry['group'], ['class' => 'pull-group', 'aria-hidden' => 'true']), Html::ul(['role' => 'group', 'aria-label' => $entry['group']], array_map($one, $entry['holds']))); }
        $isInside = isset($entry['holds']) || isset($entry['branch']);
        // What is chosen, or ticked, has a tick instead of its picture
        $icon = isset($entry['isNow']) || isset($entry['isOn']) ? (($entry['isNow'] ?? $entry['isOn']) ? 'check' : '') : ($entry['icon'] ?? '');
        $inside = [$icon === '' ? Html::span('', ['class' => 'icon']) : Icon::show($icon), Html::span(Menu::says($entry), ['class' => 'pull-title']),
            ($entry['is'] ?? '') === '' ? null : [Html::span(': ', ['class' => 'only-heard']), Html::span($entry['is'], ['class' => 'pull-is'])],
            ! empty($entry['isOff']) && ($entry['says'] ?? '') !== '' ? Html::small([' ', $entry['says']]) : null,
            isset($entry['keys']) ? Html::kbd($entry['keys'], ['aria-hidden' => 'true']) : null];
        $look = ['role' => isset($entry['isNow']) ? 'menuitemradio' : (isset($entry['isOn']) ? 'menuitemcheckbox' : 'menuitem'), 'aria-checked' => isset($entry['isNow']) || isset($entry['isOn']) ? (($entry['isNow'] ?? $entry['isOn']) ? 'true' : 'false') : null, 'aria-current' => empty($entry['isHere']) ? null : 'page',
            'tabindex' => '-1', 'class' => empty($entry['isDangerous']) ? null : 'danger', 'aria-keyshortcuts' => $entry['keys'] ?? null, 'data-says' => empty($entry['isOff']) ? (($entry['says'] ?? '') ?: null) : null, 'data-key' => $menu->key($entry) ?: null];
        if (! $isInside) { return Html::li(['role' => 'none'], $menu->choice($entry, $inside, $look)); }
        return Html::li(['role' => 'none'], Html::a(['href' => isset($entry['branch']) ? $menu->address($entry['branch']) : $menu->address()] + $look + ['aria-haspopup' => 'menu', 'aria-expanded' => 'false', 'data-later' => ! isset($entry['holds'])], $inside), isset($entry['holds']) ? $menu->pull($entry['holds'], $entry['title']) : null);
    };
    return Html::ul(['role' => 'menu', 'aria-label' => $title, 'class' => 'pull'], array_map($one, $entries ?: [['title' => t('There is nothing here at the moment.'), 'isOff' => true]]));
};
