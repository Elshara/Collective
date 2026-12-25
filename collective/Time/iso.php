<?php
namespace Collective;

/**
 * Writes a time for programs.
 *
 *     Time::iso(86400)  →  '1970-01-02T00:00:00Z'
 */
return function (int $time): string {
    return gmdate('Y-m-d\TH:i:s\Z', $time);
};
