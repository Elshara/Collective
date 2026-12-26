<?php
namespace Collective;

/** Writes the numbers of all things that are taken along into the folder, one in each line. */
return function (Export $export, float $end): bool {
    $ids = Export::ids($export->author(), (array) $export->choice);
    if (file_put_contents($export->folder() . '/ids', implode("\n", $ids)) === false) { throw new Problem(t('There is not enough space on the server.')); }
    $export->total = count($ids);
    $export->done = 0;
    $export->chosen = array_flip($ids);
    return true;
};
