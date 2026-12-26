<?php
namespace Collective;

return ['title' => 'Somebody answers me', 'icon' => 'message-circle', 'order' => 1, 'on' => 'reply', 'mail' => 'now', 'joins' => true, 'about' => 'root',
    'to' => static fn (Idea $idea) => $idea->state !== 'public' ? [] : [Idea::get($idea->parent)?->person, Idea::get($idea->root)?->person],
    'text' => '{actor} has answered: {idea}', 'many' => '{actor} and {others} have answered: {idea}'];
