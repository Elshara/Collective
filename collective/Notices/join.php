<?php
namespace Collective;

return ['title' => 'Somebody joins my space', 'icon' => 'log-in', 'order' => 30, 'on' => 'join', 'group' => 'Spaces', 'joins' => true, 'push' => false,
    'to' => static fn (Idea $idea, Person $person) => $idea instanceof Space && $idea->roleOf($person) !== null ? $idea->guides(true) : [],
    'text' => '{actor} has joined {idea}', 'many' => '{actor} and {others} have joined {idea}'];
