<?php
namespace Collective;

/**
 * Returns the people in a conversation.
 *
 *     array_map(static fn ($person) => $person->name, Chat::people(Chat::between([ada(), ben()])))  →  ['ada', 'ben']
 */
return function (Chat $chat): array {
    $ids = Link::targets($chat->id, 'invites', 500);
    sort($ids);
    return array_values(array_filter(Thing::many($ids), static fn ($one) => $one instanceof Person));
};
