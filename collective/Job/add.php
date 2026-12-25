<?php
namespace Collective;

/**
 * Plans work: the word $name in Jobs/ does it as soon as possible, or after some seconds.
 *
 *     Job::add('happened', ['action' => 'like'], 60);
 *     Db::value('SELECT url FROM {job} ORDER BY id DESC LIMIT 1')  →  'collective:happened'
 */
return function (string $name, array $data = [], int $delay = 0): void {
    Jobs::get($name);
    \Collective_Jobs::add("collective:$name", $data, 'application/json', $delay);
};
