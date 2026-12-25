<?php
namespace Collective;

return ['title' => 'Somebody joins my space', 'icon' => 'log-in', 'order' => 30, 'on' => 'join', 'group' => 'Spaces', 'joins' => true, 'push' => false,
    'to' => static fn (Thing $thing, Person $person) => $thing instanceof Space && $thing->roleOf($person) !== null ? $thing->guides(true) : [],
    'text' => '{actor} has joined {thing}', 'many' => '{actor} and {others} have joined {thing}'];
