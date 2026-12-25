<?php
namespace Collective;

/**
 * Changes the file of a person or a thing, so that open pages notice that something is new.
 *
 *     Pulse::beat(ada());
 *     is_file(Files::root() . '/pulse/' . Pulse::file('thing ' . ada()->id) . '.txt')  →  true
 */
return function (Thing $about): void {
    static $isReady = null;
    $folder = Files::root() . '/pulse';
    $isReady ??= is_dir($folder) || @mkdir($folder, 0755, true);
    if ($isReady && $about->id) { @file_put_contents("$folder/" . Pulse::file("thing $about->id") . '.txt', dechex((int) (microtime(true) * 1000))); }
};
