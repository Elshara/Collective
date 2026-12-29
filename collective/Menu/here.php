<?php
namespace Collective;

/**
 * Returns the menus that stand on a page. Where something is asked, they are still those of the page from which somebody has come; and the pages of the menu that are
 * about one idea, such as "Local" of a comment, are about that one in everything they offer.
 *
 *     $post = make('post', ['title' => 'Tea'], ada()); $answer = make('comment', ['about' => $post->id, 'text' => 'With milk'], ben());
 *     Person::current(ada());
 *     $here = static fn (string $page, array $query) => Menu::here(new Page(Pages::get($page), "/$page", [], $query));
 *     [$here('menu', ['of' => $post->url()])->part, $here('menu', ['of' => $post->url(), 'about' => $answer->id])->part?->id === $answer->id]  →  [null, true]
 *     $here('details', ['about' => $post->id])->idea?->id === $post->id  →  true
 *
 * What somebody cannot see is not there.
 *
 *     $here('menu', ['about' => '987654'])->part  →  null
 */
return function (Page $page): Menu {
    if ($page->word->name === 'do') { return Menu::from(); }
    $menu = Menu::at(Menu::of($page));
    $id = $page->query['about'] ?? null;
    $about = in_array($page->word->name, ['menu', 'details', 'function', 'same'], true) && is_scalar($id) && ctype_digit((string) $id) ? Idea::get((int) $id) : null;
    return $about && $about->id !== $menu->idea?->id && $menu->person->sees($about) ? $menu->with($about) : $menu;
};
