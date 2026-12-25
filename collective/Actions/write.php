<?php
namespace Collective;

return ['title' => 'Write a message', 'about' => 'Start a conversation that nobody else sees', 'icon' => 'mail', 'order' => 3, 'group' => 'use', 'kinds' => ['person'], 'who' => ['member'], 'states' => ['public'], 'choice' => true, 'limit' => [60, 600],
    'fields' => ['text' => ['type' => 'rich', 'title' => 'Message', 'size' => 'small', 'required' => true]],
    'fits' => static fn (Thing $thing, Person $person): bool => $thing->id !== $person->id && $thing->origin === '' && ! Link::exists($thing->id, 'blocks', $person->id),
    'do' => static function (Thing $thing, array $values, Person $person, Outcome $outcome): Thing {
        $chat = Chat::between([$person, $thing]);
        $outcome->go = $chat->url();
        return Chat::write($chat, $person, $values);
    }];
