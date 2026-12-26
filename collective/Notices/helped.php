<?php
namespace Collective;

return ['title' => 'Somebody wants to help me', 'icon' => 'heart-handshake', 'order' => 13, 'on' => 'help',
    'to' => static fn (Idea $idea, Person $person): array => Link::exists($person->id, 'helps', $idea->id) ? [(int) $idea->belongsTo()?->person, $idea->person] : [],
    'text' => '{actor} will do it: {idea}'];
