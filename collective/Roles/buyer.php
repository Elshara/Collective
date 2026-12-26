<?php
namespace Collective;

/** Bought is the thing itself, what decides about it, or what one of these is in: a course, for the files of a lesson. */
return ['title' => 'Buyers', 'about' => 'People who have paid for it, or for what it is part of', 'icon' => 'shopping-bag', 'order' => 36,
    'fits' => static function (Person $person, Thing $thing): bool {
        if (! $person->id) { return false; }
        foreach (array_filter([$thing->id, $thing->place, $thing->gate, $thing->gate ? (int) Thing::get($thing->gate)?->place : 0]) as $id) { if (Link::exists($person->id, 'bought', $id)) { return true; } }
        return Link::exists($person->id, 'supports', $thing->circle ?: $thing->person);
    }];
