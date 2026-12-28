<?php
namespace Collective;

/**
 * Shows what can be chosen in a part of the menu. Each entry has a "title" and an "address"; "says" explains it, "icon" stands
 * before it, "asks" opens it in the same place, and "isNow" is where somebody is already. What an entry "sends" is done at once. A
 * heading says what they have in common; "folded", they open below it.
 *
 *     $html = (string) Menu::entries([['title' => 'Photos', 'address' => '/photos', 'says' => '17'], ['title' => 'Look', 'address' => '/do/set_look', 'asks' => true]], 'Lists');
 *     [str_contains($html, '<h3'), str_contains($html, 'href="/photos"'), substr_count($html, 'data-does="ask"')]  →  [true, true, 1]
 *     str_contains((string) Menu::entries([['title' => 'Undo', 'address' => '/do/undo', 'sends' => ['step' => 'last']]]), 'name="step" value="last"')  →  true
 *     str_contains((string) Menu::entries([['title' => 'Photos', 'address' => '/photos']], 'More', true), '<summary>More</summary>')  →  true
 *     Menu::entries([null], 'Lists')->isEmpty()  →  true
 */
return function (array $entries, string $heading = '', bool $isFolded = false): Html {
    $entries = array_values(array_filter($entries));
    if (! $entries) { return Html::raw(''); }
    $list = Html::ul(['class' => 'ways'], array_map(static function ($entry) {
        if ($entry instanceof Html) { return Html::li($entry); }
        $icon = $entry['icon'] ?? 'arrow-right';
        $inside = [$icon instanceof Html ? $icon : Icon::show($icon), Html::span(Html::b($entry['title']), ($entry['says'] ?? '') === '' ? null : [' ', Html::small($entry['says'])])];
        if (isset($entry['sends'])) { return Html::li(Html::form(['method' => 'post', 'action' => $entry['address'], 'data-does' => 'act'], array_map(static fn ($name, $value) => Html::input(['type' => 'hidden', 'name' => $name, 'value' => $value]), array_keys($entry['sends']), $entry['sends']), Html::button(['class' => 'way'], $inside))); }
        return Html::li(Html::a(['href' => $entry['address'], 'class' => 'way', 'data-does' => empty($entry['asks']) ? null : 'ask', 'aria-current' => empty($entry['isNow']) ? null : 'page'], $inside));
    }, $entries));
    if ($isFolded) { return Html::details(['class' => 'more'], Html::summary($heading), $list); }
    return Html::section(['class' => 'entries'], $heading === '' ? null : Html::h3($heading, ['class' => 'group-title']), $list);
};
