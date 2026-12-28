<?php
namespace Collective;

/**
 * Returns the part of a page that the address names on which somebody has opened the menu, such as the text at /welcome#idea-17. What does not
 * stand on that page is none of its parts.
 *
 *     $page = make('page', ['title' => 'Welcome'], olivia()); $text = make('text', ['text' => 'Hello', 'place' => $page->id], olivia()); $post = make('post');
 *     $of = static fn (int $id) => Menu::part(new Page(Pages::get('manage'), '/manage', [], ['of' => $page->url() . "#idea-$id"]), $page);
 *     [$of($text->id) === $text, $of($post->id)]  →  [true, null]
 *     Menu::part(new Page(Pages::get('manage'), '/manage', [], ['of' => $page->url()]), $page)  →  null
 */
return function (Page $page, Idea $of): ?Idea {
    if (! preg_match('/#idea-(\d+)$/', Menu::of($page), $match) || ! isset($of->ranks()[(int) $match[1]])) { return null; }
    $part = Idea::get((int) $match[1]);
    return $part && Person::current()->sees($part) ? $part : null;
};
