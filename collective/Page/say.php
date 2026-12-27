<?php
namespace Collective;

/**
 * Keeps a message for the next page that the person opens: "Published." There can be ways to go on from there, or back to how
 * it was, as in Action/ways.php.
 *
 *     Page::say('Published.');
 *     str_contains(Page::said(Page::find('/')), 'Published.')  →  true
 *     Page::said(Page::find('/'))->isEmpty()  →  true
 *     Page::say('Saved.', true, [['title' => 'Add to …', 'address' => '/do/collect?about=5', 'asks' => true]]);
 *     str_contains(Page::said(Page::find('/')), '<a href="/do/collect?about=5" data-does="ask">Add to …</a>')  →  true
 */
return function (string $message, bool $isGood = true, array $ways = []): void {
    if ($message === '') { return; }
    $value = Crypto::encode(json_encode([mb_substr($message, 0, 600), $isGood, $ways], JSON_UNESCAPED_UNICODE));
    $_COOKIE['said'] = $value . '.' . Crypto::sign($value, 'said');
    if (! headers_sent()) { setcookie('said', $_COOKIE['said'], ['expires' => time() + 60, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => Request::isSecure()]); }
};
