<?php
namespace Collective;

return ['title' => 'Somebody asks to join my space', 'icon' => 'user-search', 'order' => 31, 'on' => 'join', 'group' => 'Spaces', 'mail' => 'now', 'joins' => true, 'opens' => 'people',
    'to' => static fn (Thing $thing, Person $person) => $thing instanceof Space && Link::exists($person->id, 'asks', $thing->id) ? $thing->guides() : [],
    'text' => '{actor} would like to join {thing}', 'many' => '{actor} and {others} would like to join {thing}'];
