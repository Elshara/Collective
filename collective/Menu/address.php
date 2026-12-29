<?php
namespace Collective;

/**
 * Returns the address of a menu, or of one inside of it: there, what it holds stands on a page. It keeps in mind what is open.
 *
 *     Person::current(ada());
 *     Menu::at('/photos')->address('file/new')  →  '/menu/file/new?of=%2Fphotos'
 *     Menu::at('')->address()  →  '/menu'
 */
return function (Menu $menu, string $branch = '', array $more = []): string {
    $query = array_filter($more + ['about' => $menu->part?->id, 'in' => $menu->in, 'of' => $menu->of]);
    return '/menu' . ($branch === '' ? '' : "/$branch") . ($query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
};
