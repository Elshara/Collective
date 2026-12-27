<?php
namespace Collective;

return ['title' => 'Write a message', 'isPrivate' => true, 'about' => 'Start a conversation that nobody else sees', 'icon' => 'mail', 'order' => 3, 'group' => 'use', 'kinds' => ['person'], 'who' => ['member'], 'states' => ['public'], 'choice' => true, 'limit' => [60, 600],
    'fields' => ['text' => ['type' => 'rich', 'title' => 'Message', 'ask' => 'What do you want to say?', 'size' => 'small', 'required' => true]],
    'fits' => static fn (Idea $idea, Person $person): bool => $idea->id !== $person->id && $idea->origin === '' && ! Link::exists($idea->id, 'blocks', $person->id),
    'do' => static function (Idea $idea, array $values, Person $person, Outcome $outcome): Idea {
        $chat = Chat::between([$person, $idea]);
        $outcome->go = $chat->url();
        return Chat::write($chat, $person, $values);
    }];
