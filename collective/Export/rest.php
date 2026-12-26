<?php
namespace Collective;

/** Closes the files that are open, so that the next slice can go on. Export/append.php shows it. */
return function (Export $export): void {
    foreach ($export->handles as $handle) { fclose($handle); }
    $export->handles = [];
    $export->names = $export->used = null;
};
