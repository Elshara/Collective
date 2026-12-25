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
 */
return function (Thing $thing, array $values, Person $person, Outcome $outcome): void {
    $value = (string) $values['value'];
    $number = (int) ($values['number'] ?? 0);
    if ($value === 'yes' && $thing->seats) {
        $taken = (int) Db::value('SELECT COALESCE(SUM(1 + COALESCE(number, 0)), 0) FROM {link} WHERE target = ? AND relation = \'attends\' AND value = \'yes\' AND source <> ?', [$thing->id, $person->id]);
        if ($taken + 1 + $number > (int) $thing->seats) { $value = 'waits'; $outcome->message = t('All places are taken. You are on the waiting list.'); }
    }
    Link::add($person->id, 'attends', $thing->id, $value, $number);
    $thing->members = (int) Db::value('SELECT COALESCE(SUM(1 + COALESCE(number, 0)), 0) FROM {link} WHERE target = ? AND relation = \'attends\' AND value = \'yes\'', [$thing->id]);
    Db::update('thing', ['members' => $thing->members], ['id' => $thing->id]);
    $thing->liven();
};
