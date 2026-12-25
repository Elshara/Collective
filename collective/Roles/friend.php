<?php
namespace Collective;

return ['title' => 'Friends of the author', 'about' => 'People who follow each other', 'icon' => 'heart', 'order' => 30,
    'fits' => static fn (Person $person, Thing $thing) => $person->isFriend($thing->person)];
