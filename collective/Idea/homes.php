<?php
namespace Collective;

/**
 * Returns the albums, folders, collections and other ideas in which somebody finds an idea, the one in which it lives
 * first: number => Idea. Spaces and the pages of people do not count.
 *
 *     $album = make('album', [], ada()); $photo = make('photo', ['place' => $album->id], ada());
 *     $list = make('collection', [], ben()); $list->add($photo); make('collection', ['audience' => 'me'], ben())->add($photo);
 *     array_keys($photo->homes()) === [$album->id, $list->id]  →  true
 *     make('post', ['place' => make('space')->id])->homes()  →  []
 */
return function (Idea $idea): array {
    if (! $idea->id) { return []; }
    $person = Person::current();
    $ids = array_map('intval', Db::column('SELECT source FROM {link} WHERE target = ? AND relation = \'holds\' ORDER BY created DESC, id DESC LIMIT 200', [$idea->id]));
    if ($idea->place && ! $idea->parent) { array_unshift($ids, $idea->place); }
    return array_filter(Idea::many($ids), static fn ($one) => ! $one instanceof Space && ! $one instanceof Person && $one->state !== 'deleted' && $person->sees($one));
};
