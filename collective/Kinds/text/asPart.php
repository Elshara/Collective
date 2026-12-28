<?php
namespace Collective;

/**
 * Shows a text on its page, with the blanks that others can fill in and the pictures that belong to it.
 *
 *     $page = make('page', ['title' => 'Welcome'], olivia()); welcomes('text', 'fill_in');
 *     str_contains(make('text', ['text' => '<p>I like {{flower}}</p>', 'place' => $page->id], olivia())->word()->asPart(make('text', ['text' => '<p>Look: #roses</p>', 'place' => $page->id], olivia())), 'href="/tag/roses"')  →  true
 */
return static fn (Idea $text): Html => $text->contents('body');
