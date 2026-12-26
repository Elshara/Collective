<?php
namespace Collective;

return ['title' => 'Followers of whoever started the conversation', 'icon' => 'user-plus', 'order' => 34, 'inner' => true,
    'fits' => static fn (Person $person, Idea $idea) => $person->id && ($person->id === $idea->circle || Link::exists($person->id, 'follows', $idea->circle))];
