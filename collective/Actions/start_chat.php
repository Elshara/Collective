<?php
namespace Collective;

return ['title' => 'New conversation', 'isPrivate' => true, 'said' => 'Sent', 'button' => 'Send', 'icon' => 'mail', 'on' => 'nothing', 'inner' => true, 'who' => ['member'], 'limit' => [20, 600],
    'fields' => ['people' => ['type' => 'people', 'title' => 'With whom?', 'ask' => 'With whom do you want to talk?', 'why' => 'Only they and you can read what is said there.', 'required' => true, 'most' => 50], 'title' => ['type' => 'line', 'title' => 'Name of the conversation', 'ask' => 'What is the conversation called?', 'help' => 'Only useful if there are several people', 'most' => 100], 'text' => ['type' => 'rich', 'title' => 'Message', 'ask' => 'What do you want to say?', 'why' => 'They get a notice with it.', 'size' => 'small', 'required' => true]],
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): Idea {
        $people = array_values(array_filter(Idea::many((array) $values['people']), static fn ($one) => $one instanceof Person && $one->id !== $person->id));
        foreach ($people as $one) { if (! Action::fits(Actions::get('write'), $one, $person)) { throw new Problem(t('{name} does not want messages from you.', ['name' => $one->title]), 'people', 403); } }
        if (! $people) { throw new Problem(t('Please choose somebody.'), 'people'); }
        $chat = Chat::between([$person, ...$people], (string) $values['title']);
        $outcome->go = $chat->url();
        return Chat::write($chat, $person, ['text' => $values['text']]);
    }];
