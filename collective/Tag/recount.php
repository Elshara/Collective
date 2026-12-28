<?php
namespace Collective;

/**
 * Counts the tags of some ideas anew, because more or fewer people see these ideas now.
 *
 *     Setting::set('privacy', 'chosen');
 *     $album = make('album', ['audience' => 'members'], ada()); make('photo', ['place' => $album->id, 'tags' => ['roses']], ada());
 *     $was = Idea::called('tag', 'roses')->audience; $album->set(['audience' => 'everyone'])->save();
 *     [$was, Idea::called('tag', 'roses')->audience]  →  ['members', 'everyone']
 */
return function (array $ids): void {
    foreach (array_chunk($ids, 500) as $part) {
        $tags = Db::column('SELECT DISTINCT text FROM {idea_value} WHERE field = \'tags\' AND idea IN (' . Db::marks($part) . ')', $part);
        if ($tags) { Tag::count($tags); }
    }
};
