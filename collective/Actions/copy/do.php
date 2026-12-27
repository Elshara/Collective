<?php
namespace Collective;

/**
 * Makes a copy, as a draft of the person who copies.
 *
 *     $post = make('post', ['title' => 'Roses', 'tags' => ['a']], ada());
 *     $copy = Action::run('copy', $post, [], ada())->made;
 *     [$copy->title, $copy->state, $copy->tags, $copy->id !== $post->id]  →  ['Copy of Roses', 'draft', ['a'], true]
 */
return function (Idea $idea, array $values, Person $person, Outcome $outcome): Idea {
    $copy = Idea::make($idea->kind, array_diff_key($idea->data, array_flip(['before', 'deleted', 'why', 'edited', 'pinned', 'locked', 'featured'])), $person);
    foreach (['title', 'text', 'summary', 'audience', 'language', 'place', 'ends'] as $name) { $copy->$name = $idea->$name; }
    if ($idea->title !== '') { $copy->title = t('Copy of {title}', ['title' => $idea->title]); }
    $copy->state = 'draft';
    $copy->save();
    $outcome->go = "/do/edit?about=$copy->id";
    return $copy;
};
