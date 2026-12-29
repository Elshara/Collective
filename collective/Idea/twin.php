<?php
namespace Collective;

/**
 * Returns a new idea with the same contents for somebody who copies it. It is not kept yet, and nobody has decided who can see it if that
 * followed something else.
 *
 *     $post = make('post', ['title' => 'Roses', 'text' => '<p>Red</p>', 'pinned' => true, 'audience' => 'members'], ada());
 *     $twin = $post->twin(ada());
 *     [$twin->id, $twin->title, $twin->text, $twin->pinned, $twin->audience]  →  [0, 'Roses', '<p>Red</p>', null, 'members']
 *     Setting::set('privacy', 'chosen');
 *     $post->twin(cora())->audience  →  ''
 */
return function (Idea $idea, Person $person): Idea {
    $twin = Idea::make($idea->kind, array_diff_key($idea->data, array_flip(['before', 'deleted', 'why', 'edited', 'pinned', 'locked', 'featured', '_example', '_open'])), $person);
    foreach (['title', 'text', 'summary', 'audience', 'language', 'place', 'ends'] as $name) { $twin->$name = $idea->$name; }
    if ($idea->gate || $idea->person !== $person->id && Setting::get('privacy') === 'chosen') { $twin->audience = ''; }
    return $twin;
};
