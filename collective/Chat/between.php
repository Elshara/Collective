<?php
namespace Collective;

/**
 * Returns the conversation of some people, or starts one. Two people have only one with each other.
 *
 *     $one = Chat::between([ada(), ben()]);
 *     Chat::between([ben(), ada()])->id === $one->id  →  true
 *     Chat::between([ada(), ben(), cora()], 'Picnic')->id === $one->id  →  false
 *     [ben()->sees($one), cora()->sees($one)]  →  [true, false]
 */
return function (array $people, string $title = ''): Chat {
    $ids = array_values(array_unique(array_map(static fn ($person) => $person->id, $people)));
    sort($ids);
    $name = count($ids) <= 2 && $title === '' ? 'chat ' . implode(' ', $ids) : '';
    if ($name !== '' && ($found = Thing::called('chat', $name))) { return $found; }
    $chat = Thing::make('chat', ['title' => $title, 'name' => $name, 'audience' => 'people'], $people[0])->save();
    foreach ($ids as $id) { Link::add($chat->id, 'invites', $id); }
    return $chat;
};
