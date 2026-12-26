<?php
namespace Collective;

/**
 * Returns whether one of the files in an archive fits a pattern.
 *
 *     [archive(['outbox.json' => '{}'])->has('/^outbox\.json$/'), archive(['a.txt' => ''])->has('/^outbox\.json$/')]  →  [true, false]
 */
return function (Archive $files, string $pattern): bool {
    return (bool) $files->names($pattern);
};
