<?php
namespace Collective;

return ['title' => 'Answers to my events', 'icon' => 'calendar-check', 'order' => 8, 'on' => 'attend', 'joins' => true, 'group' => 'Events',
    'to' => static fn (Idea $idea, Person $person) => in_array(Link::value($person->id, 'attends', $idea->id), ['yes', 'waits'], true) ? [$idea->person] : [],
    'text' => '{actor} wants to come: {idea}', 'many' => '{actor} and {others} want to come: {idea}'];
