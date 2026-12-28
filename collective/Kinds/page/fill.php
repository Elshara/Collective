<?php
namespace Collective;

/**
 * Puts on a page what stands on another one, in the same order: texts, lists and buttons are copied, and what the other page points to is
 * pointed to here as well. What somebody cannot see is left out.
 *
 *     $page = make('page', ['title' => 'Welcome', 'text' => ''], olivia()); $post = make('post', ['title' => 'Roses']); $page->add($post);
 *     $text = make('text', ['text' => 'Hello', 'place' => $page->id], olivia()); make('text', ['text' => 'Secret', 'place' => $page->id, 'audience' => 'me'], cora()); $page->order([$text->id, $post->id]);
 *     $copy = Action::run('copy', $page, [], olivia())->made;
 *     [$first, $second] = array_values(Idea::many($copy->held()));
 *     [count($copy->held()), $first->text, $first->id !== $text->id, $first->place === $copy->id, $second === $post]  →  [2, 'Hello', true, true, true]
 *     $copy->_left  →  ['text']
 *
 * Nobody sees more of it than before.
 *
 *     Setting::set('privacy', 'chosen'); make('text', ['text' => 'For members', 'place' => $page->id, 'audience' => 'members'], olivia());
 *     $copy = Action::run('copy', $page, [], olivia())->made; $ids = $copy->held();
 *     Idea::get(end($ids))->audience  →  'members'
 */
return static function (Idea $page, Idea $from, Person $person): void {
    $n = 0;
    foreach ($from->ranks() as $id => [, , $isPointedTo]) {
        $part = Idea::get($id);
        if (! $part || $part->state === 'draft' || ! $person->sees($part)) { continue; }
        if ($isPointedTo) { Link::add($page->id, 'holds', $id, '', ++$n); continue; }
        $twin = $part->twin($person);
        // Nobody sees more than before: what follows its page follows the new one, and the friends of somebody else are not one's own
        $twin->audience = $part->gate ? '' : ($part->person === $person->id || in_array($part->audience, ['everyone', 'members', 'me'], true) ? $part->audience : 'me');
        [$twin->place, $twin->position] = [$page->id, ++$n];
        $twin->save();
    }
    if ($n && $page->state === 'draft') { Actions::get('edit')->leave([$page], 'text'); }
};
