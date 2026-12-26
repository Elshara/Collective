<?php
namespace Collective;

/**
 * Notes that something has happened to an idea: it moves up in lists by activity, and its counters are renewed.
 *
 *     $post = make('post', ['active' => 5]);
 *     $post->liven()->active >= time() - 5  →  true
 *
 * An album, a folder or a project is as lively as what is in it.
 *
 *     $folder = make('folder', ['active' => 5]); $album = make('album', ['active' => 5, 'place' => $folder->id]);
 *     make('photo', ['place' => $album->id])->liven();
 *     [$album->active > 5, $folder->active > 5]  →  [true, true]
 */
return function (Idea $idea): Idea {
    $idea->active = time();
    Db::update('idea', ['active' => $idea->active], ['id' => $idea->id]);
    $holder = $idea->place && ! $idea->parent ? Idea::get($idea->place) : null;
    if ($holder?->word()->holds) { $holder->liven(); }
    return Idea::recount($idea);
};
