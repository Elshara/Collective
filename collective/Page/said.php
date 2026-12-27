<?php
namespace Collective;

/**
 * Shows the message that has been kept for this page, once. The keyboard and the screen reader begin there, see said.js.
 *
 *     Page::say('Deleted.', true, [['title' => 'Undo', 'address' => '/do/undo', 'asks' => false, 'sends' => ['step' => 7]]]); $html = (string) Page::said(Page::find('/'));
 *     [str_contains($html, '<input type="hidden" name="step" value="7">'), substr_count($html, 'Deleted.')]  →  [true, 1]
 */
return function (Page $page): Html {
    [$value, $signature] = explode('.', (string) ($_COOKIE['said'] ?? '')) + ['', ''];
    if ($value === '') { return Html::raw(''); }
    unset($_COOKIE['said']);
    if (! headers_sent()) { setcookie('said', '', ['expires' => 1, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => Request::isSecure()]); }
    if (! Crypto::verify($value, 'said', $signature)) { return Html::raw(''); }
    [$message, $isGood, $ways] = (array) json_decode(Crypto::decode($value), true) + ['', true, []];
    return Html::section(['class' => 'message', 'role' => $isGood ? null : 'alert', 'aria-labelledby' => 'said', 'tabindex' => '-1', 'data-does' => 'said'],
        Icon::show($isGood ? 'circle-check' : 'circle-alert'), Html::span($message, ['class' => 'grow', 'id' => 'said']),
        array_map(static fn ($way) => empty($way['sends']) ? Html::a($way['title'], ['href' => $way['address'], 'data-does' => $way['asks'] ? 'ask' : null])
            : Html::form(['method' => 'post', 'action' => $way['address'], 'data-does' => 'act'], array_map(static fn ($name, $value) => Html::input(['type' => 'hidden', 'name' => $name, 'value' => $value]), array_keys($way['sends']), $way['sends']), Html::button($way['title'], ['class' => 'small-button'])), $ways));
};
