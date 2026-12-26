<?php
namespace Collective;

return ['title' => 'Somebody follows me', 'icon' => 'user-plus', 'order' => 20, 'on' => 'follow', 'group' => 'People', 'joins' => true,
    'to' => static fn (Idea $idea, Person $person) => $idea->kind === 'person' && Link::exists($person->id, 'follows', $idea->id) ? [$idea->id] : ($idea instanceof Space && Link::exists($person->id, 'follows', $idea->id) ? [$idea->person] : []),
    'text' => '{actor} follows {idea}', 'many' => '{actor} and {others} follow {idea}'];
