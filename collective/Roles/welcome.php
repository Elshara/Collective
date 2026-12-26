<?php
namespace Collective;

/**
 * People for whom somebody has opened an album, a folder or a project of their own. As long as nothing has been chosen, an
 * album is open to the same people as what it is in: in a space to its members, in a folder to those who may add to it.
 */
return ['title' => 'People who may add something', 'one' => 'Welcome', 'about' => 'Those for whom an album, a folder or a project has been opened', 'icon' => 'folder-plus', 'order' => 24,
    'fits' => static function (Person $person, Idea $idea): bool {
        if (! $person->id || $person->origin !== '') { return false; }
        for ($n = 0; $n < 30 && isset(Field::all($idea->kind)['open']); $n++) {
            $above = $idea->open || ! $idea->place ? null : Idea::get($idea->place);
            if ($above instanceof Space) { return $above->roleOf($person) !== null; }
            if ($above) { $idea = $above; continue; }
            return match ((string) $idea->open) {
                'members' => true,
                'place' => ($space = Space::around($idea)) && $space->roleOf($person) !== null,
                'followers' => Link::exists($person->id, 'follows', $idea->person),
                'friends' => $person->isFriend($idea->person),
                default => false,
            };
        }
        return false;
    }];
