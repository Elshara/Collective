<?php
namespace Collective;

/**
 * Renews the picture of an album, a folder or the like after something in it has changed, and then that of everything which
 * shows this one. Returns whether it is another picture now.
 *
 *     $folder = make('folder', [], ada()); $album = make('album', ['place' => $folder->id], ada()); $list = make('collection', [], ben()); Link::add($list->id, 'holds', $album->id);
 *     $photo = make('photo', ['place' => $album->id, 'image' => ['url' => '/files/a/b.png', 'type' => 'image/png']], ada());
 *     [$album->picture, $folder->picture, $list->picture]  →  ['/files/a/b.png', '/files/a/b.png', '/files/a/b.png']
 *     $photo->state = 'deleted'; $photo->save();
 *     [$album->picture, $folder->picture, $list->picture, $folder->repaint()]  →  ['', '', '', false]
 */
return function (Idea $idea, array $seen = []): bool {
    if (! $idea->id || ! $idea->word()->attaches || isset($seen[$idea->id])) { return false; }
    $picture = $idea->depict();
    if ($picture === $idea->picture) { return false; }
    $idea->picture = $picture;
    Db::update('idea', ['picture' => $picture], ['id' => $idea->id]);
    // Two collections can point to each other: each is painted only once
    $seen[$idea->id] = true;
    foreach (array_unique([$idea->place, ...Link::sources($idea->id, 'holds')]) as $id) { if ($id && ($holder = Idea::get($id))) { $holder->repaint($seen); } }
    return true;
};
