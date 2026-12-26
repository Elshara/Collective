<?php
namespace Collective;

/** Everybody who comes is reminded a day before an event, and once more in the last hour. */
return ['title' => 'Reminds people of events', 'every' => 600, 'do' => static function (array $data): void {
    $now = (int) ($data['now'] ?? time());
    $kinds = array_keys(array_filter(Kinds::all(), static fn ($kind) => (bool) $kind->attend));
    foreach (Db::pairs('SELECT t.id, v.number FROM {thing} t JOIN {thing_value} v ON v.thing = t.id AND v.field = \'time\' AND v.position = 0 WHERE t.kind IN (' . Db::marks($kinds) . ') AND t.state = \'public\' AND t.ends > ? AND v.number > ? AND v.number <= ? ORDER BY v.number LIMIT 500', [...$kinds, $now, $now, $now + 86400]) as $id => $starts) {
        $event = Thing::get((int) $id);
        $step = (int) $starts . ($starts - $now <= 3600 ? ' hour' : ' day');
        if ($event->reminded === $step) { continue; }
        Thing::keep($event, 'reminded', $step);
        $people = Db::column('SELECT source FROM {link} WHERE target = ? AND relation = \'attends\' AND value IN (\'yes\', \'maybe\')', [$event->id]);
        foreach (array_unique(array_map('intval', [$event->person, ...$people])) as $one) { if (($person = Thing::get($one)) instanceof Person) { Notice::send($person, 'soon', $event); } }
    }
}];
