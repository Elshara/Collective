<?php
namespace Collective;

/**
 * Keeps a message for the next page that the person opens: "Published." With the number of what has been done, it can be
 * undone from there; and there can be ways to go on from there, as in Action/ways.php.
 *
 *     Page::say('Published.', 5);
 *     str_contains(Page::said(Page::find('/')), 'Published.')  →  true
 *     Page::said(Page::find('/'))->isEmpty()  →  true
 *     Page::say('Saved.', null, true, [['title' => 'Add to …', 'address' => '/do/collect?about=5', 'asks' => true]]);
 *     str_contains(Page::said(Page::find('/')), '<a href="/do/collect?about=5" data-does="ask">Add to …</a>')  →  true
 */
return function (string $message, ?int $undo = null, bool $isGood = true, array $ways = []): void {
    if ($message === '') { return; }
    $value = Crypto::encode(json_encode([mb_substr($message, 0, 600), $undo, $isGood, $ways], JSON_UNESCAPED_UNICODE));
    $_COOKIE['said'] = $value . '.' . Crypto::sign($value, 'said');
    if (! headers_sent()) { setcookie('said', $_COOKIE['said'], ['expires' => time() + 60, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => Request::isSecure()]); }
};
