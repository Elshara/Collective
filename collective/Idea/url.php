<?php
namespace Collective;

/**
 * Returns the address of the page of an idea.
 *
 *     Idea::make('photo', ['id' => 25, 'title' => 'Roses at dawn'])->url()  →  '/photos/25-roses-at-dawn'
 *     Idea::make('person', ['id' => 3, 'name' => 'ada'])->url()  →  '/@ada'
 *     Idea::make('space', ['id' => 4, 'name' => 'gardeners'])->url()  →  '/gardeners'
 *     Idea::make('comment', ['id' => 6, 'root' => 0])->url()  →  '/comments/6'
 *
 * What is only a part of a page, such as a text on it, is found there.
 *
 *     $page = make('page', ['title' => 'Welcome'], olivia()); $text = make('text', ['text' => 'Hello', 'place' => $page->id], olivia());
 *     $text->url() === $page->url() . "#idea-$text->id"  →  true
 */
return function (Idea $idea, bool $isFull = false): string {
    $origin = $isFull ? Request::origin() : '';
    if ($idea->kind === 'person') { return "$origin/@$idea->name"; }
    if ($idea->parent && ($root = Idea::get($idea->root ?: $idea->parent)) && $root->id !== $idea->id) { return $root->url($isFull) . "#idea-$idea->id"; }
    if ($idea->word()->isPiece && $idea->place && ($holder = Idea::get($idea->place))) { return $holder->url($isFull) . "#idea-$idea->id"; }
    if ($idea->name !== '' && $idea->word()->named) { return $origin . rtrim('/' . $idea->word()->prefix, '/') . "/$idea->name"; }
    $slug = Text::slug($idea->title);
    return "$origin/{$idea->word()->address}/$idea->id" . ($slug === '' ? '' : "-$slug");
};
