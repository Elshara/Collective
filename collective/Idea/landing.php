<?php
namespace Collective;

/**
 * Returns where somebody finds what they have just added: on its own page, or in the album or on the page into which it has been put.
 *
 *     $post = make('post', [], ada()); $album = make('album', [], ada()); $photo = make('photo', ['place' => $album->id], ada());
 *     [$post->landing() === $post->url(), $photo->landing() === $album->url()]  →  [true, true]
 *
 * An album in a folder is a place of its own, and wants to be filled. In a space, everything has its page.
 *
 *     $inner = make('album', ['place' => make('folder', [], ada())->id], ada()); $talk = make('post', ['place' => make('space', [], ada())->id], ada());
 *     [$inner->landing() === $inner->url(), $talk->landing() === $talk->url()]  →  [true, true]
 *
 * On a page it is at its place.
 *
 *     $page = make('page', ['title' => 'Welcome'], olivia()); $text = make('text', ['text' => 'Hello', 'place' => $page->id], olivia());
 *     $text->landing() === $page->url() . "#idea-$text->id"  →  true
 *     Setting::set('start', $page->url());
 *     [$text->landing() === "/#idea-$text->id", $page->landing()]  →  [true, '/']
 */
return function (Idea $idea): string {
    if (in_array($idea->state, ['public', 'away'], true) && $idea->word()->can('goes') && ($goes = $idea->word()->goes($idea)) !== null) { return $goes; }
    $holder = $idea->place && ! $idea->parent && ($idea->word()->isPiece || ! $idea->word()->holds) ? Idea::get($idea->place) : null;
    $first = Home::first(Person::current());
    $at = static fn (Idea $one) => $first instanceof Idea && $first->id === $one->id ? '/' : $one->url();
    if (! $holder || $holder instanceof Space || $holder instanceof Person) { return $at($idea); }
    return $holder->word()->is('page') ? $at($holder) . "#idea-$idea->id" : $holder->url();
};
