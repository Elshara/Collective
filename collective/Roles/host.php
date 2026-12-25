<?php
namespace Collective;

return ['title' => 'Hosts of the space', 'about' => 'Whoever has made the space, and others who run it', 'icon' => 'crown', 'order' => 20,
    'fits' => static fn (Person $person, Thing $thing) => ($space = Space::around($thing)) && $space->roleOf($person) === 'host'];
