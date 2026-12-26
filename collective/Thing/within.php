<?php
namespace Collective;

/**
 * Returns the facts for a view of what is in a thing. What is in something that is not public yet is shown to those who may
 * see it.
 *
 *     $album = make('album', ['state' => 'draft'], ada()); $photo = make('photo', ['place' => $album->id], ada());
 *     $photo->state  →  'away'
 *     (new Find($album->within(), ada()))->ids()  →  [$photo->id]
 *     (new Find($album->within(), ben()))->ids()  →  []
 *     $album->within(['size' => 5])['size']  →  5
 */
return function (Thing $thing, array $facts = []): array {
    return $facts + ['kinds' => $thing->holds() ?: ['any'], 'place' => $thing->id, 'sort' => 'placed'] + ($thing->state === 'public' ? [] : ['states' => ['public', 'away']]);
};
