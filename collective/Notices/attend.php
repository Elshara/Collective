<?php
namespace Collective;

return ['title' => 'Answers to my events', 'icon' => 'calendar-check', 'order' => 8, 'on' => 'attend', 'joins' => true, 'group' => 'Events',
    'to' => static fn (Thing $thing, Person $person) => in_array(Link::value($person->id, 'attends', $thing->id), ['yes', 'waits'], true) ? [$thing->person] : [],
    'text' => '{actor} wants to come: {thing}', 'many' => '{actor} and {others} want to come: {thing}'];
