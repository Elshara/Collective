<?php
namespace Collective;

return ['title' => 'Followers of whoever started the conversation', 'icon' => 'user-plus', 'order' => 34, 'inner' => true,
    'fits' => static fn (Person $person, Thing $thing) => $person->id && ($person->id === $thing->circle || Link::exists($person->id, 'follows', $thing->circle))];
