<?php
namespace Collective;

return ['title' => 'Co-authors', 'about' => 'People who write it together with the author', 'icon' => 'users', 'order' => 11,
    'fits' => static fn (Person $person, Thing $thing) => Link::exists($person->id, 'writes', $thing->id)];
