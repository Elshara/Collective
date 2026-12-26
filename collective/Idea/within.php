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
 */
return function (Idea $idea, array $facts = []): array {
    return $facts + ['kinds' => $idea->holds(true) ?: ['any'], 'in' => $idea->id, 'sort' => 'placed'] + ($idea->state === 'public' ? [] : ['states' => ['public', 'away']]);
};
