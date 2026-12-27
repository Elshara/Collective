<?php
namespace Collective;

/** One of the devices, or this one, no longer shows notices. */
return ['title' => 'No longer on this device', 'inPerson' => true, 'said' => 'This device does not show notices any more', 'icon' => 'close', 'group' => 'account', 'on' => 'nothing', 'who' => ['member'], 'inner' => true, 'silent' => true, 'takes' => ['device'],
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
        if ((int) ($values['device'] ?? 0)) { Db::exec('DELETE FROM {pass} WHERE id = ? AND person = ? AND type = \'device\'', [(int) $values['device'], $person->id]); }
        else { Db::exec('DELETE FROM {pass} WHERE session = ? AND person = ? AND type = \'device\'', [\Collective_Session::current(), $person->id]); }
        $outcome->go = '/settings/notices';
    }];
