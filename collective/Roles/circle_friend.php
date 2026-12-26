<?php
namespace Collective;

return ['title' => 'Friends of whoever started the conversation', 'icon' => 'heart', 'order' => 33, 'inner' => true,
    'fits' => static fn (Person $person, Idea $idea) => $person->id && ($person->id === $idea->circle || $person->isFriend($idea->circle))];
