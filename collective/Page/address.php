<?php
namespace Collective;

/**
 * Returns the address of the page with its parameters, and with changes to them; null takes one out.
 *
 *     $page = Page::find('/photos', ['sort' => 'best', 'page' => '2']);
 *     $page->address()  →  '/photos?sort=best&page=2'
 *     $page->address(['page' => null, 'words' => 'roses'])  →  '/photos?sort=best&words=roses'
 */
return function (Page $page, array $changes = []): string {
    $query = array_filter($changes + $page->query, static fn ($value) => $value !== null && $value !== '' && $value !== []);
    uksort($query, static fn ($a, $b) => (array_search($a, array_keys($page->query), true) === false ? 99 : array_search($a, array_keys($page->query), true)) <=> (array_search($b, array_keys($page->query), true) === false ? 99 : array_search($b, array_keys($page->query), true)));
    $path = implode('/', array_map(static fn ($part) => strtr(rawurlencode($part), ['%40' => '@']), explode('/', $page->path)));
    return $path . ($query ? '?' . http_build_query($query, '', '&') : '');
};
