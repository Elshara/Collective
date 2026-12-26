<?php
namespace Collective;

return ['title' => 'People whom the author follows', 'icon' => 'user-check', 'order' => 32,
    'fits' => static fn (Person $person, Idea $idea) => Link::exists($idea->person, 'follows', $person->id)];
