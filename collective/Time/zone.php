<?php
namespace Collective;

/**
 * Returns the time zone for showing times: that of the current person, or that of the network.
 *
 *     Time::zone()->getName()  →  'UTC'
 */
return function (): \DateTimeZone {
    static $zones = [];
    $name = (string) (Person::current()->data['time_zone'] ?? '');
    if ($name === '') { $name = function_exists('xg_timezone') ? \xg_timezone()->getName() : (string) Setting::get('time_zone', 'UTC'); }
    try { return $zones[$name] ??= new \DateTimeZone($name); }
    catch (\Exception $e) { return $zones[$name] = new \DateTimeZone('UTC'); }
};
