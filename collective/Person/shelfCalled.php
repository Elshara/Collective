<?php
namespace Collective;

/**
 * Returns the album, the folder or the collection of somebody that has a certain name, and makes it if there is none. With
 * $place, it belongs to that idea.
 *
 *     $list = ada()->shelfCalled('collection', 'Best roses');
 *     [$list->kind, $list->title, ada()->shelfCalled('collection', 'Best roses')->id === $list->id]  →  ['collection', 'Best roses', true]
 *     $post = make('post', [], ada());
 *     [ada()->shelfCalled('album', 'Our garden', $post)->place === $post->id, ada()->shelfCalled('album', 'Our garden', ada())->place]  →  [true, 0]
 *     Rule::set('member', 'publish', 'album', 'never');
 *     ada()->shelfCalled('album', 'Summer')  →  throws
 */
return function (Person $person, string $kind, string $title, ?Idea $place = null): Idea {
    $in = $place && $place->id !== $person->id ? $place->id : 0;
    $row = Db::row('SELECT * FROM {idea} WHERE person = ? AND kind = ? AND title = ? AND place = ? AND state = \'public\' ORDER BY id DESC LIMIT 1', [$person->id, $kind, $title, $in]);
    if ($row) { return Idea::from($row); }
    $outcome = Action::run('publish', null, ['kind' => $kind, 'title' => $title, 'place' => (string) $in], $person);
    return $outcome->made ?? throw new Problem(reset($outcome->problems) ?: $outcome->message, 'new');
};
