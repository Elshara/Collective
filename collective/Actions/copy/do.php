<?php
namespace Collective;

/**
 * Makes a copy, as a draft of the person who copies.
 *
 *     $post = make('post', ['title' => 'Roses', 'tags' => ['a']], ada());
 *     $copy = Action::run('copy', $post, [], ada())->made;
 *     [$copy->title, $copy->state, $copy->tags, $copy->id !== $post->id]  →  ['Copy of Roses', 'draft', ['a'], true]
 */
return function (Thing $thing, array $values, Person $person, Outcome $outcome): Thing {
    $copy = Thing::make($thing->kind, array_diff_key($thing->data, array_flip(['before', 'deleted', 'why', 'edited', 'pinned', 'locked', 'featured'])), $person);
    foreach (['title', 'text', 'summary', 'audience', 'language', 'place', 'ends'] as $name) { $copy->$name = $thing->$name; }
    if ($thing->title !== '') { $copy->title = t('Copy of {title}', ['title' => $thing->title]); }
    $copy->state = 'draft';
    $copy->save();
    $outcome->go = "/do/edit?thing=$copy->id";
    return $copy;
};
