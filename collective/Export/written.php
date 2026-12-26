<?php
namespace Collective;

/** Writes the finished file as a whole to a temporary place, and returns its path; for sending it elsewhere, and for tests. */
return function (Export $export): string {
    $path = tempnam(Files::temporaryDirectory(), 'out-');
    $file = fopen($path, 'wb');
    foreach ($export->pieces() as $piece) { if (fwrite($file, $piece) !== strlen($piece)) { throw new Problem(t('There is not enough space on the server.')); } }
    fclose($file);
    return $path;
};
