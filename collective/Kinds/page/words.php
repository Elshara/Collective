<?php
namespace Collective;

/**
 * Returns the words of what stands on a page, so that the page is found by them. What only some of those may see who see the page is
 * not among them, and neither is what the page only points to: that is found by itself.
 *
 *     $page = make('page', ['title' => 'Welcome'], olivia()); welcomes('text');
 *     make('text', ['text' => '<p>Bring <b>cake</b></p>', 'place' => $page->id], olivia()); make('text', ['text' => 'Secret', 'place' => $page->id, 'audience' => 'me'], olivia()); $page->add(make('post', ['title' => 'Roses'], ada()));
 *     $page->word()->words($page)  →  'Bring cake'
 *     array_column((new Find(['kinds' => ['page'], 'words' => 'cake'], ada()))->ideas(5), 'title')  →  ['Welcome']
 *     (new Find(['kinds' => ['page'], 'words' => 'secret'], ada()))->ids(5)  →  []
 *
 * Without buttons, it is what the page has to say:
 *
 *     make('action', ['title' => 'Join us', 'text' => '', 'does' => 'open', 'opens' => 'page:sign_up', 'place' => $page->id], olivia());
 *     [$page->word()->words($page), $page->word()->words($page, false)]  →  ["Bring cake\nJoin us", 'Bring cake']
 */
return static function (Idea $page, bool $hasButtons = true): string {
    $words = [];
    foreach (Idea::many(array_keys(array_filter($page->ranks(), static fn ($rank) => ! $rank[2]))) as $part) {
        if (in_array($part->state, ['public', 'away'], true) && ($part->gate || $part->audience === 'everyone') && ($hasButtons || $part->kind !== 'action')) { array_push($words, $part->title, Text::plain($part->text)); }
    }
    return implode("\n", array_filter($words, static fn ($text) => trim($text) !== ''));
};
