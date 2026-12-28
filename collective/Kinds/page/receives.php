<?php
namespace Collective;

/**
 * Something stands on a page now. What the page has said itself becomes the first text on it: then all parts are alike, and each can be
 * changed, moved and taken away. A draft does not ask any more what stands on it.
 *
 *     $page = make('page', ['title' => 'Welcome', 'text' => '<p>Come in</p>'], olivia()); $list = make('view', ['title' => 'Photos', 'view' => ['kinds' => ['photo']], 'place' => $page->id], olivia());
 *     $page->word()->receives($page); [$first, $second] = $page->held();
 *     [Idea::get($first)->kind, Idea::get($first)->text, $second === $list->id, $page->text]  →  ['text', '<p>Come in</p>', true, '']
 *     $page->word()->receives($page);
 *     count($page->held())  →  2
 *
 *     $draft = make('page', ['title' => 'New', 'state' => 'draft'], olivia()); make('text', ['text' => 'Hello', 'place' => $draft->id], olivia());
 *     $draft->word()->receives($draft);
 *     $draft->_left  →  ['text']
 */
return function (Idea $page): void {
    if ($page->state === 'draft') { Actions::get('edit')->leave([$page], 'text'); }
    if ($page->text === '') { return; }
    $ranks = array_column($page->ranks(), 0);
    Idea::make('text', ['text' => $page->text, 'place' => $page->id, 'position' => $ranks ? min($ranks) - 1 : 1, 'language' => $page->language], $page->author())->save();
    $page->text = '';
    $page->save();
};
