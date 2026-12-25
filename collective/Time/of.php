<?php
namespace Collective;

/**
 * Returns the seconds since 1970 for what a field with a time contains, or null. A number with four digits is a year.
 *
 *     Time::of(3600)  →  3600
 *     Time::of('36000')  →  36000
 *     Time::of('1970-01-02')  →  86400
 *     Time::of(null)  →  null
 */
return function (mixed $value): ?int {
    if (is_int($value) || is_float($value) || is_string($value) && preg_match('/^\d{1,3}$|^\d{5,}$/', $value)) { return (int) $value; }
    return is_string($value) && $value !== '' ? Time::read($value) : null;
};
