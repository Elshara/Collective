<?php
namespace Collective;

return ['title' => 'Hosts of the space', 'one' => 'Host of the space', 'about' => 'Whoever has made the space, and others who run it', 'icon' => 'crown', 'order' => 20,
    'fits' => static fn (Person $person, Idea $idea) => ($space = Space::around($idea)) && $space->roleOf($person) === 'host'];
