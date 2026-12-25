<?php
namespace Collective;

/**
 * Returns the numbers of the people who look after a thing: the guides of its space, or the moderators of the network.
 *
 *     Person::keepers(make('post'))  →  [olivia()->id, cora()->id]
 *     $space = make('space', [], ada());
 *     Person::keepers(make('post', ['place' => $space->id], ben()))  →  [ada()->id]
 */
return function (Thing $thing): array {
    if ($space = Space::around($thing)) { return $space->guides(); }
    $ids = Db::column('SELECT v.thing FROM {thing_value} v JOIN {thing} t ON t.id = v.thing WHERE v.field = \'role\' AND v.text IN (\'moderator\', \'administrator\') AND t.kind = \'person\' AND t.state = \'public\' ORDER BY t.id');
    $owner = Person::of((string) Setting::get('owner'));
    return array_values(array_unique(array_map('intval', array_merge($owner ? [$owner->id] : [], $ids))));
};
