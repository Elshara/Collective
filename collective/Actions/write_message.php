<?php
namespace Collective;

return ['title' => 'Send', 'isPrivate' => true, 'said' => 'Sent', 'after' => '', 'icon' => 'send', 'inner' => true, 'kinds' => ['chat'], 'who' => ['invited', 'author'], 'only' => ['invited', 'author'], 'states' => ['public'], 'limit' => [120, 600],
    'fields' => static fn (array $ideas, array $values): array => Field::asked('message'),
    'do' => static fn (Chat $chat, array $values, Person $person, Outcome $outcome): Idea => Chat::write($chat, $person, $values)];
