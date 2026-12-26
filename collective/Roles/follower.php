<?php
namespace Collective;

return ['title' => 'Followers of the author', 'icon' => 'user-plus', 'order' => 31,
    'fits' => static fn (Person $person, Idea $idea) => Link::exists($person->id, 'follows', $idea->person)];
