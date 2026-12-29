<?php
namespace Collective;

/**
 * Makes one entry of a toolbar: a link, a button, or a menu that opens there. How something is now is said and shown; with "pictures", the words are still read out.
 *
 *     Person::current(ada());
 *     $menu = Menu::at(make('post', [], ada())->url());
 *     $tool = static fn (string $what, string $style = 'both') => (string) Toolbar::tool($menu, $menu->entry($what), $style);
 *     [str_contains($tool('page:search'), 'href="/search'), str_contains($tool('page:search'), '<svg'), str_contains($tool('page:search', 'words'), '<svg')]  →  [true, true, false]
 *     [str_contains($tool('deed:pin'), 'aria-pressed="false"'), str_contains($tool('menu:file/new'), 'aria-haspopup="menu"'), str_contains($tool('page:search', 'pictures'), 'class="only-heard"')]  →  [true, true, true]
 *
 * What is waiting is a number, which goes up and down while the page is open.
 *
 *     str_contains($tool('page:notices'), 'data-counts="notices"')  →  true
 */
return function (Menu $menu, array|string $entry, string $style = 'both'): Html {
    if ($entry === '-') { return Html::span('', ['role' => 'separator', 'aria-orientation' => 'vertical']); }
    $icon = (string) ($entry['icon'] ?? '');
    $isInside = isset($entry['branch']) || isset($entry['holds']);
    // Without a picture there have to be words, whatever has been chosen
    $isPicture = $style === 'pictures' && $icon !== '';
    $title = Menu::says($entry);
    $isOn = $entry['isNow'] ?? $entry['isOn'] ?? null;
    $inside = [$style === 'words' || $icon === '' ? null : Icon::show($icon), Html::span($title, ['class' => $isPicture ? 'only-heard' : 'tool-title']),
        isset($entry['counts']) ? Html::span($entry['counts'][1] ?: '', ['class' => 'badge', 'data-counts' => $entry['counts'][0], 'hidden' => ! $entry['counts'][1]]) : null,
        isset($entry['counts']) || ($entry['is'] ?? '') === '' ? null : [Html::span(': ', ['class' => 'only-heard']), Html::span($entry['is'], ['class' => $isPicture ? 'only-heard' : 'tool-is'])]];
    $look = ['class' => ['tool', empty($entry['isDangerous']) ? '' : 'danger'], 'aria-keyshortcuts' => $entry['keys'] ?? null, 'title' => $isPicture ? $title : (($entry['says'] ?? '') ?: null), 'data-key' => $menu->key($entry) ?: null] + (empty($entry['isHere']) ? [] : ['aria-current' => 'page']);
    if ($isInside) {
        $address = isset($entry['branch']) ? $menu->address($entry['branch']) : $menu->address('own/what', ['what' => $menu->key($entry)]);
        return Html::a(['href' => $address, 'data-does' => 'pull', 'aria-haspopup' => 'menu', 'rel' => 'nofollow'] + $look, $inside);
    }
    return $menu->choice($entry, $inside, $look + [isset($entry['sends']) || isset($entry['runs']) ? 'aria-pressed' : 'aria-current' => $isOn === null ? null : ($isOn ? 'true' : 'false')]);
};
