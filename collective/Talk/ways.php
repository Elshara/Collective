<?php
namespace Collective;

/**
 * Shows what can be chosen, as a numbered list: with a click, or by writing the number or the name. An offer "sends" something
 * to the action "build", or has the "address" of something to look at; with "goes", a click leads there.
 *
 *     $html = (string) Talk::ways([['title' => 'Event', 'icon' => 'calendar', 'says' => 'tomorrow', 'sends' => ['kind' => 'event', 'words' => 'Picnic']], ['title' => 'Look for it', 'icon' => 'search', 'address' => '/search?words=x']]);
 *     [str_contains($html, 'action="/do/build"'), str_contains($html, 'name="kind" value="event"'), str_contains($html, 'href="/say?look=%2Fsearch%3Fwords%3Dx"')]  →  [true, true, true]
 */
return function (array $offers, string $label = ''): Html {
    $n = 0;
    return Html::ol(['class' => 'talk-ways', 'aria-label' => $label !== '' ? $label : t('What you can choose')], array_map(static function ($offer) use (&$n) {
        $inside = [Html::span(++$n, ['class' => 'way-number']), Icon::show($offer['icon'] ?? 'arrow-right'), Html::span(Html::b($offer['title']), empty($offer['says']) ? null : [' ', Html::small($offer['says'])])];
        if (isset($offer['sends'])) { return Html::li(Html::form(['method' => 'post', 'action' => $offer['to'] ?? '/do/build'], array_map(static fn ($name, $value) => Html::input(['type' => 'hidden', 'name' => $name, 'value' => $value]), array_keys($offer['sends']), $offer['sends']), Html::button(['class' => 'way', 'data-way' => $offer['title']], $inside))); }
        $address = $offer['address'];
        $isLook = empty($offer['goes']) && empty($offer['asks']) && ! str_starts_with($address, '/say?');
        return Html::li(Html::a(['class' => 'way', 'data-way' => $offer['title'], 'href' => $isLook ? '/say?look=' . rawurlencode($address) : $address, 'data-does' => empty($offer['asks']) ? null : 'ask'], $inside));
    }, array_values($offers)));
};
