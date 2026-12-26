<?php
namespace Collective;

/**
 * Returns the word by which something from an old place is found again: the format, the old place, and the number there.
 *
 *     Thing::make('import', ['format' => 'wordpress', 'site' => 'old.example'], ada())->key('5')  →  'wordpress old.example 5'
 */
return function (Import $import, string $id): string {
    return Import::was(trim("$import->format $import->site") . " $id");
};
