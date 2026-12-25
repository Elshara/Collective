<?php
namespace Collective;

return ['title' => 'Friends of whoever started the conversation', 'icon' => 'heart', 'order' => 33, 'inner' => true,
    'fits' => static fn (Person $person, Thing $thing) => $person->id && ($person->id === $thing->circle || $person->isFriend($thing->circle))];
