<?php
namespace Collective;

/**
 * Makes a copy, as a draft of the person who copies.
 *
 *     $post = make('post', ['title' => 'Roses', 'tags' => ['a']], ada());
 *     $copy = Action::run('copy', $post, [], ada())->made;
 *     [$copy->title, $copy->state, $copy->tags, $copy->id !== $post->id]  →  ['Copy of Roses', 'draft', ['a'], true]
 *
 * Where each thing says for itself who can see it, nobody else has said it for a copy of something that is not one's own.
 *
 *     Setting::set('privacy', 'chosen');
 *     [Action::run('copy', $post, [], ada())->made->audience, Action::run('copy', $post, [], olivia())->made->audience]  →  ['everyone', '']
 */
return function (Idea $idea, array $values, Person $person, Outcome $outcome): Idea {
    $copy = $idea->twin($person);
    if ($idea->title !== '') { $copy->title = t('Copy of {title}', ['title' => $idea->title]); }
    $copy->state = 'draft';
    $copy->save();
    if ($idea->kind === 'page') { $copy->word()->fill($copy, $idea, $person); }
    $outcome->go = "/do/edit?about=$copy->id";
    return $copy;
};
