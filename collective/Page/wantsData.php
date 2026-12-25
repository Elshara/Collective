<?php
namespace Collective;

/**
 * Returns whether a program has asked for the page, and not a person.
 *
 *     $page = Page::find('/');
 *     $page->wantsData()  →  false
 *     $_SERVER['HTTP_ACCEPT'] = 'application/json';
 *     $page->wantsData()  →  true
 *     $_SERVER['HTTP_ACCEPT'] = 'text/html,application/json';
 *     $page->wantsData()  →  false
 */
return function (Page $page): bool {
    $accept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
    return $page->word->isData || str_contains($accept, 'json') && ! str_contains($accept, 'text/html');
};
