<?php
namespace Collective;

/**
 * Adds a message to a conversation. Everybody else in it gets a notice.
 *
 *     $chat = Chat::between([ada(), ben()]);
 *     $message = Chat::write($chat, ada(), ['text' => '<p>Hello Ben</p>']);
 *     [$message->kind, $message->parent === $chat->id, ben()->sees($message), cora()->sees($message)]  →  ['message', true, true, false]
 */
return function (Chat $chat, Person $person, array $values): Thing {
    $message = Thing::make('message', ['parent' => $chat->id, 'audience' => 'people'], $person)->set($values)->save();
    Db::update('thing', ['active' => $message->published, 'replies' => $chat->replies + 1], ['id' => $chat->id]);
    $chat->active = $message->published;
    $chat->replies++;
    Chat::read($chat, $person);
    foreach (Chat::people($chat) as $one) { if ($one->id !== $person->id) { Pulse::beat($one->id); } }
    Pulse::beat($chat->id);
    return $message;
};
