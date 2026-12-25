<?php
namespace Collective;

return ['title' => 'Members of the space', 'about' => 'Everyone who has joined the space', 'icon' => 'users', 'order' => 22,
    'fits' => static fn (Person $person, Thing $thing) => ($space = Space::around($thing)) && $space->roleOf($person) !== null];
