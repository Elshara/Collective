<?php
namespace Collective;

/**
 * Names something that belongs to an idea, such as a button or a number, so that it says by itself what it is about. Screen
 * readers list all links and buttons of a page, and people who speak to their device call them by these names.
 *
 *     $post = make('article', ['title' => 'How to cut roses']);
 *     $post->label('Like')  →  'Like: How to cut roses'
 *     $post->label('And you?')  →  'And you? How to cut roses'
 */
return function (Idea $idea, string $what, int $length = 50): string {
    $values = ['what' => $what, 'title' => $idea->headline($length)];
    return preg_match('/[.?!…]$/u', $what) ? t('{what} {title}', $values) : t('{what}: {title}', $values);
};
