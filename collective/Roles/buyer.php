<?php
namespace Collective;

return ['title' => 'Buyers', 'about' => 'People who have paid for it, or for what it is part of', 'icon' => 'shopping-bag', 'order' => 36,
    'fits' => static fn (Person $person, Thing $thing) => Link::exists($person->id, 'bought', $thing->root ?: $thing->id) || $thing->place && Link::exists($person->id, 'bought', $thing->place)
            || Link::exists($person->id, 'supports', $thing->circle ?: $thing->person)];
