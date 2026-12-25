<?php
namespace Collective;

return ['title' => 'Guides of the space', 'about' => 'People who look after a space', 'icon' => 'shield', 'order' => 21,
    'fits' => static fn (Person $person, Thing $thing) => ($space = Space::around($thing)) && in_array($space->roleOf($person), ['host', 'guide'], true)];
