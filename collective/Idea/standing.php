<?php
namespace Collective;

/**
 * Returns what stands on a page, in its order, as far as whoever looks at it may see it: texts, lists, buttons, and whatever the page
 * points to. What is not finished yet does not stand there.
 *
 *     $page = make('page', ['title' => 'Welcome'], olivia()); $post = make('post', ['title' => 'Roses'], ada());
 *     [$first, $draft, $second] = [make('text', ['text' => 'One', 'place' => $page->id], olivia()), make('text', ['text' => 'Two', 'place' => $page->id, 'state' => 'draft'], olivia()), make('view', ['title' => 'Three', 'place' => $page->id, 'audience' => 'me'], olivia())];
 *     $page->add($post); $page->order([$first->id, $second->id, $post->id]);
 *     Person::current(olivia());
 *     array_keys($page->standing()) === [$first->id, $second->id, $post->id]  →  true
 *     Person::current(ben());
 *     array_keys($page->standing()) === [$first->id, $post->id]  →  true
 *
 * What is on a draft is seen by whoever writes it.
 *
 *     $page->state = 'draft'; $page->save();
 *     array_keys($page->standing()) === [$post->id]  →  true
 *     Person::current(olivia());
 *     count($page->standing())  →  3
 */
return function (Idea $idea, ?Person $person = null): array {
    $person ??= Person::current();
    return array_filter(Idea::warm(Idea::many($idea->held())), static fn ($one) => in_array($one->state, ['public', 'away'], true) && $person->sees($one));
};
