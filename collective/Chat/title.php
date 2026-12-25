<?php
namespace Collective;

/**
 * Returns how a conversation is called for somebody: its name, or the names of the others.
 *
 *     Chat::title(Chat::between([ada(), ben()]), ada())  →  'Ben'
 *     Chat::title(Chat::between([ada(), ben(), cora()], 'Picnic'), ada())  →  'Picnic'
 *     Chat::title(Chat::between([ada(), ben(), cora()]), ada())  →  'Cora, Ben'
 */
return function (Chat $chat, Person $person): string {
    if ($chat->title !== '') { return $chat->title; }
    $names = array_map(static fn ($one) => $one->title, array_filter(Chat::people($chat), static fn ($one) => $one->id !== $person->id));
    return $names ? implode(', ', array_slice($names, 0, 4)) . (count($names) > 4 ? ' …' : '') : t('Notes to myself');
};
