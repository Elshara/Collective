<?php
namespace Collective;

/**
 * Returns the conversation of some people, or starts one. Two people have only one with each other.
 *
 *     $one = Chat::between([ada(), ben()]);
 *     Chat::between([ben(), ada()])->id === $one->id  →  true
 *     Chat::between([ada(), ben(), cora()], 'Picnic')->id === $one->id  →  false
 *     [ben()->sees($one), cora()->sees($one)]  →  [true, false]
 *     Action::run('delete', $one, [], ada());
 *     Chat::between([ada(), ben()])->state  →  'public'
 */
return function (array $people, string $title = ''): Chat {
    $ids = array_values(array_unique(array_map(static fn ($person) => $person->id, $people)));
    sort($ids);
    $name = count($ids) <= 2 && $title === '' ? 'chat ' . implode(' ', $ids) : '';
    if ($name !== '' && ($found = Idea::called('chat', $name)) && $found->state !== 'deleted') { return $found; }
    $chat = Idea::make('chat', ['title' => $title, 'name' => $name, 'audience' => 'people'], $people[0])->save();
    foreach ($ids as $id) { Link::add($chat->id, 'invites', $id); }
    return $chat;
};
