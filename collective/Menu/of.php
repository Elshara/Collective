<?php
namespace Collective;

/**
 * Returns the address of what the menus of a page are about: the page itself or, on the pages of the menu, the one from which somebody has come. Only addresses of
 * this network count.
 *
 *     Menu::of(new Page(Pages::get('kind'), '/photos', ['photo']))  →  '/photos'
 *     Menu::of(new Page(Pages::get('menu'), '/menu/file', ['file'], ['of' => '/photos?sort=best']))  →  '/photos?sort=best'
 *     Menu::of(new Page(Pages::get('menu'), '/menu/file', ['file'], ['of' => 'https://example.com/']))  →  ''
 */
return function (Page $page): string {
    $name = $page->word->name;
    if (in_array($name, ['add', 'menu', 'do'], true)) { return Page::back(is_string($page->query['of'] ?? null) ? $page->query['of'] : '', ''); }
    return $page->status !== 200 || in_array($name, ['sign_in', 'sign_up'], true) ? '' : ($name === 'home' ? '/' : $page->address());
};
