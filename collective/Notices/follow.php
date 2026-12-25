<?php
namespace Collective;

return ['title' => 'Somebody follows me', 'icon' => 'user-plus', 'order' => 20, 'on' => 'follow', 'group' => 'People', 'joins' => true,
    'to' => static fn (Thing $thing, Person $person) => $thing->kind === 'person' && Link::exists($person->id, 'follows', $thing->id) ? [$thing->id] : ($thing instanceof Space && Link::exists($person->id, 'follows', $thing->id) ? [$thing->person] : []),
    'text' => '{actor} follows {thing}', 'many' => '{actor} and {others} follow {thing}'];
