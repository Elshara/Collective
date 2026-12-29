<?php
namespace Collective;

/**
 * Returns the menus as they are at the page from which somebody has come: the one below a window, or the one before this. With an idea, the local menu is about that one.
 *
 *     $post = make('post', ['title' => 'Tea'], ada());
 *     Person::current(ada());
 *     $_SERVER['HTTP_REFERER'] = Request::origin() . '/photos?sort=best';
 *     [Menu::from()->of, Menu::from($post)->part?->id === $post->id]  →  ['/photos?sort=best', true]
 *     $_SERVER['HTTP_REFERER'] = Request::origin() . $post->url();
 *     [Menu::from($post)->idea?->id === $post->id, Menu::from($post)->part]  →  [true, null]
 *
 * Whoever comes from a page of the menu has come from the page that this is about.
 *
 *     $_SERVER['HTTP_REFERER'] = Request::origin() . '/menu/file/new?of=%2Fphotos';
 *     Menu::from()->of  →  '/photos'
 *
 * Where nobody says where they have come from, it is what the page itself is about.
 *
 *     $_SERVER['HTTP_REFERER'] = '';
 *     Page::current(new Page(Pages::get('do'), '/do/edit', ['edit'], ['about' => $post->id]));
 *     Menu::from()->of === $post->url()  →  true
 */
return function (?Idea $about = null): Menu {
    $from = Page::back(is_string($_GET['go'] ?? null) ? $_GET['go'] : ($_SERVER['HTTP_REFERER'] ?? ''), '');
    parse_str((string) parse_url($from, PHP_URL_QUERY), $query);
    $page = $from === '' ? Page::current() : Page::find(rawurldecode((string) parse_url($from, PHP_URL_PATH)), $query);
    $menu = Menu::at($page ? Menu::of($page) : '');
    return $about && $about->id !== $menu->idea?->id ? $menu->with($about) : $menu;
};
