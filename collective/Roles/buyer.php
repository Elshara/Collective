<?php
namespace Collective;

/** Bought is the idea itself, what decides about it, or what one of these is in: a course, for the files of a lesson. */
return ['title' => 'Buyers', 'one' => 'Buyer', 'about' => 'People who have paid for it, or for what it is part of', 'icon' => 'shopping-bag', 'order' => 36, 'inner' => true, // offered as soon as something can be paid for
    'fits' => static function (Person $person, Idea $idea): bool {
        if (! $person->id) { return false; }
        foreach (array_filter([$idea->id, $idea->place, $idea->gate, $idea->gate ? (int) Idea::get($idea->gate)?->place : 0]) as $id) { if (Link::exists($person->id, 'bought', $id)) { return true; } }
        return Link::exists($person->id, 'supports', $idea->circle ?: $idea->person);
    }];
