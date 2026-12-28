<?php
namespace Collective;

/**
 * Returns the album, the folder or the collection of somebody that has a certain name, and makes it if there is none. With
 * $place, it belongs to that idea. A new one is seen by its maker alone where it has to be said who can see something.
 *
 *     $list = ada()->shelfCalled('collection', 'Best roses');
 *     [$list->kind, $list->title, ada()->shelfCalled('collection', 'Best roses')->id === $list->id]  →  ['collection', 'Best roses', true]
 *     $post = make('post', [], ada());
 *     [ada()->shelfCalled('album', 'Our garden', $post)->place === $post->id, ada()->shelfCalled('album', 'Our garden', ada())->place]  →  [true, 0]
 *     Setting::set('privacy', 'chosen');
 *     [ada()->shelfCalled('collection', 'Seeds')->audience, ada()->shelfCalled('album', 'Seeds', $post)->audience]  →  ['me', 'everyone']
 *     Rule::set('member', 'publish', 'album', 'never');
 *     ada()->shelfCalled('album', 'Summer')  →  throws
 */
return function (Person $person, string $kind, string $title, ?Idea $place = null): Idea {
    $in = $place && $place->id !== $person->id ? $place->id : 0;
    $row = Db::row('SELECT * FROM {idea} WHERE person = ? AND kind = ? AND title = ? AND place = ? AND state = \'public\' ORDER BY id DESC LIMIT 1', [$person->id, $kind, $title, $in]);
    if ($row) { return Idea::from($row); }
    $isToSay = (bool) (Field::askedIn($kind, $in ? $place : null)['audience'] ?? null)?->required;
    $outcome = Action::run('publish', null, ['kind' => $kind, 'title' => $title, 'place' => (string) $in] + ($isToSay ? ['audience' => 'me'] : []), $person);
    return $outcome->made ?? throw new Problem(reset($outcome->problems) ?: $outcome->message, 'new');
};
