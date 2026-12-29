<?php
namespace Collective;

/** The menu had three parts once. Whoever has kept this address finds what there is to see in the menu "View". */
return ['title' => 'View', 'opens' => static fn (): bool => (bool) Menu::at()->titles(), 'show' => static fn (Page $page): mixed => $page->go('/menu/view' . ($page->query ? '?' . http_build_query($page->query, '', '&', PHP_QUERY_RFC3986) : ''))];
