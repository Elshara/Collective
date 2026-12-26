<?php
namespace Collective;

/**
 * Writes an address as it is remembered, so that http and https, and a slash at the end, make no difference.
 *
 *     [Import::was('https://www.Old.example/2019/Roses/'), Import::was('http://old.example/2019/roses#top')]  →  ['old.example/2019/roses', 'old.example/2019/roses']
 *     [Import::was('/2019/Roses/'), Import::was('/?p=5'), Import::was('/')]  →  ['/2019/roses', '/?p=5', '/']
 *     strlen(Import::was('https://x.example/' . str_repeat('a', 500)))  →  173
 */
return static function (string $address): string {
    $text = mb_strtolower(preg_replace('~^https?://(www\.)?~i', '', trim($address)));
    $text = preg_replace('~#.*$~', '', $text);
    $text = strlen($text) > 1 ? rtrim($text, '/') : $text;
    return strlen($text) > 185 ? mb_strcut($text, 0, 140) . ' ' . md5($text) : $text;
};
