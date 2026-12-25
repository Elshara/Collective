<?php
namespace Collective;

return ['title' => 'People whom the author follows', 'icon' => 'user-check', 'order' => 32,
    'fits' => static fn (Person $person, Thing $thing) => Link::exists($thing->person, 'follows', $person->id)];
