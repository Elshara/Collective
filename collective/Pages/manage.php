<?php
namespace Collective;

/** The menu had three parts once. Whoever has kept this address finds everything on the page with all menus. */
return ['title' => 'Manage', 'who' => ['member'], 'show' => static function (Page $page): mixed {
    if ($page->rest) { throw new Problem(t('This page does not exist.'), '', 404); }
    return $page->go('/menu' . ($page->query ? '?' . http_build_query($page->query, '', '&', PHP_QUERY_RFC3986) : ''));
}];
