<?php
namespace Collective;

/**
 * Returns the facts for a view of what is in an idea, and of what it points to. What is in something that is not public yet
 * is shown to those who may see it.
 *
 *     $album = make('album', ['state' => 'draft'], ada()); $photo = make('photo', ['place' => $album->id], ada());
 *     $photo->state  →  'away'
 *     (new Find($album->within(), ada()))->ids()  →  [$photo->id]
 *     (new Find($album->within(), ben()))->ids()  →  []
 *     $album->within(['size' => 5])['size']  →  5
 *
 * On the page of a person and in a space, it is what stands there on its own, the most recent first.
 *
 *     $folder = make('folder', [], ada()); make('folder', ['place' => $folder->id], ada());
 *     (new Find(ada()->within(['kinds' => ['folder']])))->ids()  →  [$folder->id]
 *     $space = make('space', [], ada()); $post = make('post', ['place' => $space->id], ben()); make('comment', ['parent' => $post->id], ada());
 *     (new Find($space->within()))->ids()  →  [$post->id]
 */
return function (Idea $idea, array $facts = []): array {
    if ($idea instanceof Space) { return $facts + ['kinds' => $idea->holds(), 'place' => $idea->id, 'sort' => 'active']; }
    if ($idea instanceof Person) { return $facts + ['kinds' => $idea->holds(), 'person' => $idea->id, 'loose' => true, 'sort' => 'active']; }
    return $facts + ['kinds' => $idea->holds(true) ?: ['any'], 'in' => $idea->id, 'sort' => 'placed'] + ($idea->state === 'public' ? [] : ['states' => ['public', 'away']]);
};
