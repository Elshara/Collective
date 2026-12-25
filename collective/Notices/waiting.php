<?php
namespace Collective;

return ['title' => 'Something waits for approval', 'icon' => 'hourglass', 'order' => 60, 'on' => ['publish', 'reply', 'release'], 'group' => 'Moderation', 'for' => 'moderator', 'joins' => true, 'opens' => '/manage/content?state=waiting',
    'to' => static fn (Thing $thing) => $thing->state === 'waiting' ? Person::keepers($thing) : [], 'text' => 'Waits for approval: {thing}', 'many' => 'Several things wait for approval, such as {thing}'];
