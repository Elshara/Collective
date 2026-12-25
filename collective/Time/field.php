<?php
namespace Collective;

/**
 * Writes a time for a field of a form, in the time zone of the person.
 *
 *     Time::field(3600)  →  '1970-01-01T01:00'
 *     Time::field(3600, false)  →  '1970-01-01'
 */
return function (int $time, bool $withTime = true): string {
    return Time::date($time, $withTime ? 'Y-m-d\TH:i' : 'Y-m-d');
};
