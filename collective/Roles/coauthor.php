<?php
namespace Collective;

return ['title' => 'Co-authors', 'one' => 'Co-author', 'about' => 'People who write it together with the author', 'icon' => 'users', 'order' => 11,
    'fits' => static fn (Person $person, Idea $idea) => Link::exists($person->id, 'writes', $idea->id)];
