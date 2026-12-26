<?php
namespace Collective;

return ['title' => 'Somebody asks to join my space', 'icon' => 'user-search', 'order' => 31, 'on' => 'join', 'group' => 'Spaces', 'mail' => 'now', 'joins' => true, 'opens' => 'people',
    'to' => static fn (Idea $idea, Person $person) => $idea instanceof Space && Link::exists($person->id, 'asks', $idea->id) ? $idea->guides() : [],
    'text' => '{actor} would like to join {idea}', 'many' => '{actor} and {others} would like to join {idea}'];
