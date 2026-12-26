<?php
namespace Collective;

return ['title' => 'Something waits for approval', 'icon' => 'hourglass', 'order' => 60, 'on' => ['publish', 'reply', 'release'], 'group' => 'Moderation', 'for' => 'moderator', 'joins' => true, 'opens' => '/manage/content?state=waiting',
    'to' => static fn (Idea $idea) => $idea->state === 'waiting' ? Person::keepers($idea) : [], 'text' => 'Waits for approval: {idea}', 'many' => 'Several ideas wait for approval, such as {idea}'];
