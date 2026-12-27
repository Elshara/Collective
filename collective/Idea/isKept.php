<?php
namespace Collective;

/**
 * Returns whether the data base knows an idea as it is now.
 *
 *     $post = make('post', ['title' => 'A']);
 *     $post->isKept()  →  true
 *     $post->title = 'B';
 *     [$post->isKept(), $post->save()->isKept(), Idea::make('post')->isKept()]  →  [false, true, false]
 */
return function (Idea $idea): bool {
    $row = $idea->id ? Db::row('SELECT * FROM {idea} WHERE id = ?', [$idea->id]) : null;
    return $row && ! Idea::diff(Idea::copyOf(new Idea($row)), Idea::copyOf($idea))[1];
};
