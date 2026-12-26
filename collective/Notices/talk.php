<?php
namespace Collective;

return ['title' => 'New comments in conversations that I follow', 'icon' => 'messages', 'order' => 2, 'on' => 'reply', 'mail' => 'daily', 'joins' => true, 'about' => 'root',
    'to' => static fn (Idea $idea) => $idea->state !== 'public' ? [] : array_diff(array_merge(Link::sources($idea->root, 'hears'), Link::sources($idea->root, 'follows')), [Idea::get($idea->parent)?->person, Idea::get($idea->root)?->person]),
    'text' => '{actor} has written something about {idea}', 'many' => '{actor} and {others} have written something about {idea}'];
