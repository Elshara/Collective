<?php
namespace Collective;

return ['title' => 'Guides of the space', 'one' => 'Guide of the space', 'about' => 'People who look after a space', 'icon' => 'shield', 'order' => 21,
    'fits' => static fn (Person $person, Idea $idea) => ($space = Space::around($idea)) && in_array($space->roleOf($person), ['host', 'guide'], true)];
