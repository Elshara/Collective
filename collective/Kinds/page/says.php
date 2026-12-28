<?php
namespace Collective;

/**
 * Returns what a page is about, in a few words: what somebody has written as its summary, or else how it begins. Search engines and other
 * websites show that.
 *
 *     $page = make('page', ['title' => 'Welcome', 'text' => ''], olivia()); make('text', ['text' => 'Secret', 'place' => $page->id, 'audience' => 'me'], olivia()); make('text', ['text' => '<p>We grow roses.</p>', 'place' => $page->id], olivia());
 *     $page->word()->says($page)  →  'We grow roses.'
 *     $page->text = '<p>Come in</p>';
 *     $page->word()->says($page)  →  'Come in'
 *     $page->summary = 'Everything about roses';
 *     $page->word()->says($page)  →  'Everything about roses'
 */
return static fn (Idea $page): string => $page->summary ?: Text::excerpt($page->text ?: strtr($page->word()->words($page, false), ["\n" => ' ']), 200);
