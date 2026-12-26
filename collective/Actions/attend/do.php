<?php
namespace Collective;

/**
 * Says whether somebody comes to an event. If all places are taken, the person is put on the waiting list.
 *
 *     $event = make('event', ['time' => ['from' => time() + 86400], 'seats' => 2], ada());
 *     Action::run('attend', $event, ['value' => 'yes', 'number' => '1'], ben());
 *     Link::value(ben()->id, 'attends', $event->id)  →  'yes'
 *     $outcome = Action::run('attend', $event, ['value' => 'yes'], cora());
 *     [Link::value(cora()->id, 'attends', $event->id), $outcome->message]  →  ['waits', 'All places are taken. You are on the waiting list.']
 *     Action::run('attend', $event, ['value' => 'no'], ben());
 *     [Link::value(cora()->id, 'attends', $event->id), Notice::text(Notice::of(cora())[0]), Thing::get($event->id)->members]  →  ['yes', 'A place has become free for you: “Event”', 1]
 */
return function (Thing $thing, array $values, Person $person, Outcome $outcome): void {
    $value = (string) $values['value'];
    $number = (int) ($values['number'] ?? 0);
    if ($value === 'yes' && $thing->seats) {
        $taken = (int) Db::value('SELECT COALESCE(SUM(1 + COALESCE(number, 0)), 0) FROM {link} WHERE target = ? AND relation = \'attends\' AND value = \'yes\' AND source <> ?', [$thing->id, $person->id]);
        if ($taken + 1 + $number > (int) $thing->seats) { $value = 'waits'; $outcome->message = t('All places are taken. You are on the waiting list.'); }
    }
    Link::add($person->id, 'attends', $thing->id, $value, $number);
    // Whoever waits moves up as soon as there is room
    if ($value !== 'waits' && $thing->seats) {
        $free = (int) $thing->seats - (int) Db::value('SELECT COALESCE(SUM(1 + COALESCE(number, 0)), 0) FROM {link} WHERE target = ? AND relation = \'attends\' AND value = \'yes\'', [$thing->id]);
        foreach (Db::all('SELECT source, number FROM {link} WHERE target = ? AND relation = \'attends\' AND value = \'waits\' ORDER BY id', [$thing->id]) as $row) {
            if (1 + (int) $row['number'] > $free) { continue; }
            $free -= 1 + (int) $row['number'];
            Link::add((int) $row['source'], 'attends', $thing->id, 'yes', (int) $row['number']);
            if (($guest = Thing::get((int) $row['source'])) instanceof Person) { Notice::send($guest, 'free', $thing); }
        }
    }
    $thing->liven();
};
