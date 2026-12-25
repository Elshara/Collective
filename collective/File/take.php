<?php
namespace Collective;

/**
 * Keeps a file that has just been uploaded.
 *
 *     File::take(['tmp_name' => picture(), 'name' => 'roses.png'], ada())['name']  →  'roses.png'
 */
return function (array $entry, Person $person): array {
    return File::add($entry['tmp_name'], $entry['name'], $person);
};
