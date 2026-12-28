<?php
namespace Collective;

/**
 * Returns whether the current person may open an address of this network. What stands there is not read.
 *
 *     $post = make('post', ['audience' => 'members'], ada());
 *     $opens = static function (Person $person, string ...$addresses) { Person::current($person); return array_map(Page::opens(...), $addresses); };
 *     $opens(ben(), '/posts', $post->url(), '/messages', '/manage/people', '/nonsense')  →  [true, true, true, false, false]
 *     $opens(Person::guest(), '/posts', $post->url(), '/messages', '/sign-in')  →  [true, false, false, true]
 */
return function (string $address): bool {
    parse_str((string) parse_url($address, PHP_URL_QUERY), $query);
    $page = Page::find(rawurldecode((string) parse_url($address, PHP_URL_PATH)), $query);
    if (! $page) { return false; }
    try { $page->allow(); return true; } catch (Problem) { return false; }
};
