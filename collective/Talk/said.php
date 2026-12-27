<?php
namespace Collective;

/**
 * Shows one turn of the conversation: what somebody has written, or what the network says.
 *
 *     $html = (string) Talk::said('Hello', true);
 *     [str_contains($html, 'is-mine'), str_contains($html, 'You:')]  →  [true, true]
 */
return function (mixed $content, bool $isMine = false, array $look = []): Html {
    return Html::div($look + ['class' => ['said', $isMine ? 'is-mine' : '']], Html::span($isMine ? t('You:') : Setting::get('name') . ':', ['class' => 'only-heard']), is_string($content) ? Html::p($content) : $content);
};
