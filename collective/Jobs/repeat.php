<?php
namespace Collective;

/** An event that repeats moves on to its next date as soon as it is over. Everybody can answer anew. */
return ['title' => 'Moves repeating events on to their next date', 'every' => 1800, 'do' => static function (array $data): void {
    $now = (int) ($data['now'] ?? time());
    foreach (Db::column('SELECT t.id FROM {thing} t JOIN {thing_value} v ON v.thing = t.id AND v.field = \'repeats\' WHERE t.state = \'public\' AND t.ends > 0 AND t.ends < ? ORDER BY t.ends LIMIT 100', [$now]) as $id) {
        $event = Thing::get((int) $id);
        $time = (array) $event->time;
        if (empty($time['from'])) { continue; }
        $first = (int) ($event->first ?: $time['from']);
        $length = max(0, (int) ($time['to'] ?? $time['from']) - (int) $time['from']);
        $zone = (string) ($event->author()->data['time_zone'] ?? Setting::get('time_zone', 'UTC'));
        $next = Time::next($first, (string) $event->repeats, $now, in_array($zone, \DateTimeZone::listIdentifiers(), true) ? new \DateTimeZone($zone) : null);
        if (! $next) { continue; }
        $event->first = $first;
        $event->held = array_slice([...(array) $event->held, ['from' => (int) $time['from'], 'came' => $event->members]], -200);
        $event->time = ['from' => $next] + (empty($time['to']) ? [] : ['to' => $next + $length]) + $time;
        $event->members = 0;
        Db::exec('DELETE FROM {link} WHERE target = ? AND relation = \'attends\'', [$event->id]);
        $event->save();
    }
}];
