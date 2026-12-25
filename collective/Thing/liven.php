<?php
namespace Collective;

/**
 * Notes that something has happened to a thing: it moves up in lists by activity, and its counters are renewed.
 *
 *     $post = make('post', ['active' => 5]);
 *     $post->liven()->active >= time() - 5  →  true
 */
return function (Thing $thing): Thing {
    $thing->active = time();
    Db::update('thing', ['active' => $thing->active], ['id' => $thing->id]);
    return Thing::recount($thing);
};
