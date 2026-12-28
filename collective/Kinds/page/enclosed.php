<?php
namespace Collective;

/**
 * Returns what stands on a page, for a copy of it such as Markdown: each text in full, and a link to everything else.
 *
 *     $page = make('page', ['title' => 'Welcome', 'text' => ''], olivia()); make('text', ['text' => '<p>Bring cake</p>', 'place' => $page->id], olivia()); $page->add($post = make('post', ['title' => 'Roses']));
 *     (string) $page->enclosed()  →  '<p>Bring cake</p><p><a href="' . $post->url() . '">Roses</a></p>'
 */
return static fn (Idea $page): Html => Html::join(array_map(static fn ($one) => $one->kind === 'text' ? Html::raw($one->text) : Html::p(Html::a($one->headline(100), ['href' => $one->url()])), array_values($page->standing())));
