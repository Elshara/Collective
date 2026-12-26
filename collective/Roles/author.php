<?php
namespace Collective;

return ['title' => 'Author', 'one' => 'Author', 'about' => 'Whoever has made it', 'icon' => 'pencil', 'order' => 10,
    'fits' => static fn (Person $person, Idea $idea) => $person->id && $idea->person === $person->id];
