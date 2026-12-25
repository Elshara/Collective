<?php
namespace Collective;

/**
 * Returns the time zones with the time that it is there now.
 *
 *     str_starts_with((new Field('time_zone', ['type' => 'zone']))->options()['Europe/Rome'], 'Europe: Rome (')  →  true
 */
return function (Field $field): array {
    $zones = [];
    $now = time();
    foreach (\DateTimeZone::listIdentifiers() as $name) {
        [$area, $place] = explode('/', $name, 2) + [1 => ''];
        $zones[$name] = ($place === '' ? $area : $area . ': ' . strtr($place, ['_' => ' ', '/' => ', '])) . ' (' . (new \DateTimeImmutable("@$now"))->setTimezone(new \DateTimeZone($name))->format('H:i') . ')';
    }
    return $zones;
};
