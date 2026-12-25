<?php
namespace Collective;

/**
 * Returns whether work of this sort is waiting already.
 *
 *     Db::exec('DELETE FROM {job}');
 *     Job::planned('pulse')  →  false
 *     Job::add('pulse');
 *     Job::planned('pulse')  →  true
 */
return function (string $name): bool {
    return (bool) Db::value('SELECT id FROM {job} WHERE url = ? AND claimed = 0 LIMIT 1', ["collective:$name"]);
};
