<?php
namespace Collective;

/**
 * Returns whether somebody may make a connection again what it was, from $now to $then; null stands for no connection. People
 * decide about their own ones. What is in an album is up to those who may fill it, and who belongs to a space to those who
 * lead it.
 *
 *     $album = make('album', [], ada()); $photo = make('photo', [], ben()); $like = ['value' => '', 'number' => null, 'data' => null]; $album->add($photo);
 *     [Link::mayChange(ada(), $album, 'holds', $photo, $like, null), Link::mayChange(ben(), $album, 'holds', $photo, $like, null), Link::mayChange(ben(), $album, 'holds', $photo, null, $like)]  →  [true, false, true]
 *     $space = make('space', [], ada()); $dina = person_called('dina'); $guide = ['value' => 'guide', 'number' => null, 'data' => null]; Link::add($dina->id, 'member', $space->id, 'guide');
 *     [Link::mayChange($dina, ben(), 'member', $space, $like, null), Link::mayChange($dina, ben(), 'member', $space, $guide, null), Link::mayChange(ada(), ben(), 'member', $space, $guide, null), Link::mayChange(ben(), $dina, 'member', $space, null, $guide)]  →  [true, false, true, false]
 */
return function (Person $person, Idea $source, string $relation, Idea $target, ?array $then, ?array $now): bool {
    if ($relation === 'holds') {
        if ($then && $now) { return $person->may('edit', $source); } // only its turn is different
        return $then ? $person->may('fill', $source) : Action::fits(Actions::get('take_out'), $target, $person, ['in' => $source->id]);
    }
    if ($relation === 'member' && $source->id !== $person->id) {
        $isTask = array_intersect(['guide', 'host'], [$then['value'] ?? '', $now['value'] ?? '']);
        return (bool) array_intersect($isTask ? ['host', 'administrator'] : ['guide', 'host', 'administrator'], $person->roles($target));
    }
    return true;
};
