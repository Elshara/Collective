<?php
namespace Collective;

/**
 * Notes that something has happened to an idea: it moves up in lists by activity, and its counters are renewed.
 *
 *     $post = make('post', ['active' => 5]);
 *     $post->liven()->active >= time() - 5  →  true
 */
return function (Idea $idea): Idea {
    $idea->active = time();
    Db::update('idea', ['active' => $idea->active], ['id' => $idea->id]);
    return Idea::recount($idea);
};
