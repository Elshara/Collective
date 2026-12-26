<?php
namespace Collective;

/** Returns what has been written so far with Export/add.php; '' if there is nothing yet. */
return function (Export $export, string $name): string {
    $file = $export->grows[$name] ?? null;
    if (! $file) { return ''; }
    if (isset($export->handles[$file])) { fflush($export->handles[$file]); }
    return (string) file_get_contents($export->folder() . "/$file");
};
