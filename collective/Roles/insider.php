<?php
namespace Collective;

return ['title' => 'Members of the space', 'one' => 'Member of the space', 'about' => 'Everyone who has joined the space', 'icon' => 'users', 'order' => 22,
    'fits' => static fn (Person $person, Idea $idea) => ($space = Space::around($idea)) && $space->roleOf($person) !== null];
