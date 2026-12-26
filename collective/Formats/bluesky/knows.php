<?php
namespace Collective;

/**
 * Returns whether this is the file with all data of an account at Bluesky.
 *
 *     Formats::get('bluesky')->knows(file_called("\x3a\xa2eroots\x81\xd8\x2a", 'repo.car'))  →  true
 */
return function (Archive $files): bool {
    if (count($files->names()) !== 1) { return false; }
    foreach ($files->parts($files->names()[0]) as $part) { return str_contains(substr($part, 0, 40), 'eroots') && ord($part[0]) > 0; }
    return false;
};
