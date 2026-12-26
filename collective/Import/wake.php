<?php
namespace Collective;

/** Remembers which files have been taken over already, so that none comes twice. */
return function (Import $import): void {
    $list = $import->folder() . '/files';
    $import->taken = is_file($list) ? (array) json_decode((string) file_get_contents($list), true) : [];
};
