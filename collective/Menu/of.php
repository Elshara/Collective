<?php
namespace Collective;

/**
 * Returns the address of what the menus of a page are about: the page itself or, on the pages of the menu, the one from which somebody has come. Only addresses of
 * this network count.
 *
 *     Menu::of(new Page(Pages::get('kind'), '/photos', ['photo']))  →  '/photos'
 *     Menu::of(new Page(Pages::get('menu'), '/menu/file', ['file'], ['of' => '/photos?sort=best']))  →  '/photos?sort=best'
 *     Menu::of(new Page(Pages::get('menu'), '/menu/file', ['file'], ['of' => 'https://example.com/']))  →  ''
 *
 * A page that says or asks something about one idea is about that idea, unless somebody has come from elsewhere.
 *
 *     $post = make('post', ['title' => 'Tea'], ada()); Person::current(ada());
 *     $of = static fn (array $query) => Menu::of(new Page(Pages::get('details'), '/details', [], $query));
 *     [$of(['about' => $post->id]) === $post->url(), $of(['about' => $post->id, 'of' => '/photos']), $of(['about' => '987654'])]  →  [true, '/photos', '']
 */
return function (Page $page): string {
    $name = $page->word->name;
    if (in_array($name, ['add', 'menu', 'do', 'details', 'function', 'same'], true)) {
        $of = Page::back(is_string($page->query['of'] ?? null) ? $page->query['of'] : '', '');
        $about = $of === '' && ! in_array($name, ['add', 'menu'], true) && ctype_digit((string) (is_scalar($page->query['about'] ?? null) ? $page->query['about'] : '')) ? Idea::get((int) $page->query['about']) : null;
        return $about && Person::current()->sees($about) ? strtok($about->url(), '#') : $of;
    }
    return $page->status !== 200 || in_array($name, ['sign_in', 'sign_up'], true) ? '' : ($name === 'home' ? '/' : $page->address());
};
