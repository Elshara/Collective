<?php
namespace Collective;

return ['title' => 'Author', 'about' => 'Whoever has made it', 'icon' => 'pencil', 'order' => 10,
    'fits' => static fn (Person $person, Thing $thing) => $person->id && $thing->person === $person->id];
