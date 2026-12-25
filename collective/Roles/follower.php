<?php
namespace Collective;

return ['title' => 'Followers of the author', 'icon' => 'user-plus', 'order' => 31,
    'fits' => static fn (Person $person, Thing $thing) => Link::exists($person->id, 'follows', $thing->person)];
