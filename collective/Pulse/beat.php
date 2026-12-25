<?php
namespace Collective;

/**
 * Changes the file of a person or a thing, so that open pages notice that something is new.
 *
 *     Pulse::beat(ada());
 *     is_file(Files::root() . '/pulse/' . Pulse::file(ada()->id) . '.txt')  →  true
 */
return function (Thing|int $about): void {
    static $isReady = null;
    $id = $about instanceof Thing ? $about->id : $about;
    $folder = Files::root() . '/pulse';
    $isReady ??= is_dir($folder) || @mkdir($folder, 0755, true);
    if ($isReady && $id) { @file_put_contents("$folder/" . Pulse::file($id) . '.txt', dechex((int) (microtime(true) * 1000))); }
};
