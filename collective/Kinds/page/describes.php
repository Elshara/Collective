<?php
namespace Collective;

/**
 * What search engines are told about a page besides: what it says.
 *
 *     $page = make('page', ['title' => 'Welcome', 'text' => ''], olivia()); make('text', ['text' => '<p>We grow roses.</p>', 'place' => $page->id], olivia());
 *     Idea::described($page)['description']  →  'We grow roses.'
 */
return static fn (Idea $page, \Closure $full): array => ['description' => $page->word()->says($page) ?: null];
