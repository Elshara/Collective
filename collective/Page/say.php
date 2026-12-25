<?php
namespace Collective;

/**
 * Keeps a message for the next page that the person opens: "Published." With the number of what has been done, it can be
 * undone from there.
 *
 *     Page::say('Published.', 5);
 *     str_contains(Page::said(Page::find('/')), 'Published.')  →  true
 *     Page::said(Page::find('/'))->isEmpty()  →  true
 */
return function (string $message, ?int $undo = null, bool $isGood = true): void {
    if ($message === '') { return; }
    $value = Crypto::encode(json_encode([mb_substr($message, 0, 600), $undo, $isGood], JSON_UNESCAPED_UNICODE));
    $_COOKIE['said'] = $value . '.' . Crypto::sign($value, 'said');
    if (! headers_sent()) { setcookie('said', $_COOKIE['said'], ['expires' => time() + 60, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => Request::isSecure()]); }
};
