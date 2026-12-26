<?php
namespace Collective;

/**
 * Shows the message that has been kept for this page, once.
 */
return function (Page $page): Html {
    [$value, $signature] = explode('.', (string) ($_COOKIE['said'] ?? '')) + ['', ''];
    if ($value === '') { return Html::raw(''); }
    unset($_COOKIE['said']);
    if (! headers_sent()) { setcookie('said', '', ['expires' => 1, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => Request::isSecure()]); }
    if (! Crypto::verify($value, 'said', $signature)) { return Html::raw(''); }
    [$message, $undo, $isGood, $ways] = (array) json_decode(Crypto::decode($value), true) + ['', null, true, []];
    return Html::div(['class' => 'message', 'role' => $isGood ? 'status' : 'alert'], Icon::show($isGood ? 'circle-check' : 'circle-alert'), Html::span($message, ['class' => 'grow']), array_map(static fn ($way) => empty($way['sends']) ? Html::a($way['title'], ['href' => $way['address'], 'data-does' => $way['asks'] ? 'ask' : null])
            : Html::form(['method' => 'post', 'action' => $way['address'], 'data-does' => 'act'], array_map(static fn ($name, $value) => Html::input(['type' => 'hidden', 'name' => $name, 'value' => $value]), array_keys($way['sends']), $way['sends']), Html::button($way['title'], ['class' => 'small-button'])), $ways),
        $undo ? Html::form(['method' => 'post', 'action' => '/do/undo'], Html::input(['type' => 'hidden', 'name' => 'step', 'value' => $undo]), Html::button(Icon::show('undo'), t('Undo'), ['class' => 'small-button'])) : null);
};
