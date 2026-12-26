<?php
namespace Collective;

/**
 * People who help with something that is to be done: whoever is named in it, and whoever may add something to the project of
 * which it is a step.
 */
return ['title' => 'Helpers', 'one' => 'Helper', 'about' => 'People who are named in something that is to be done, and those who may add something to its project', 'icon' => 'hand', 'order' => 12,
    'fits' => static function (Person $person, Idea $idea): bool {
        if (! $person->id || Kind::tick($idea->word())?->tick !== true) { return false; }
        if (Link::exists($person->id, 'helps', $idea->id)) { return true; }
        $holder = $idea->belongsTo();
        return $holder && $person->may('fill', $holder);
    }];
