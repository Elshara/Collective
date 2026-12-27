<?php
namespace Collective;

/**
 * Makes a key for a program and returns it. Only a hash of it is kept, so nobody can find it out later.
 *
 *     $key = Pass::make(ada(), 'Weather station', ['can' => 'some', 'actions' => ['publish'], 'kinds' => ['photo']]);
 *     [str_starts_with($key, 'collective_'), strlen($key) > 40, Db::value('SELECT COUNT(*) FROM {pass} WHERE code = ?', [$key])]  →  [true, true, 0]
 *     $pass = Pass::opened($key);
 *     [$pass->title, $pass->person === ada()->id, $pass->can, $pass->actions, $pass->kinds, $pass->works()]  →  ['Weather station', true, 'some', ['publish'], ['photo'], true]
 */
return function (Person $person, string $title, array $limits = [], int $expires = 0): string {
    $key = 'collective_' . Crypto::token(32);
    Db::insert('pass', ['person' => $person->id, 'type' => 'key', 'code' => hash('sha256', $key), 'session' => '', 'title' => mb_substr($title, 0, 100), 'data' => json_encode(array_intersect_key($limits, array_flip(['can', 'actions', 'kinds', 'places']))), 'created' => time(), 'used' => 0, 'expires' => $expires]);
    return $key;
};
