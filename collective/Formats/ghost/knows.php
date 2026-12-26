<?php
namespace Collective;

/**
 * Returns whether this is an export from Ghost.
 *
 *     $knows = Formats::get('ghost')->part('knows');
 *     [$knows(file_called('{"db":[{"meta":{"exported_on":1,"version":"5.1"},"data":{"posts":[]}}]}', 'x.ghost.json')), $knows(file_called('{"db":[1]}', 'x.json'))]  →  [true, false]
 */
return function (Archive $files): bool {
    if (count($files->names()) !== 1) { return false; }
    foreach ($files->parts($files->names()[0]) as $part) { return (bool) preg_match('/^\s*(\{\s*"db"\s*:\s*\[\s*)?\{\s*"meta"\s*:\s*\{[^}]*"exported_on"/', substr($part, 0, 2000)); }
    return false;
};
