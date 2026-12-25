<?php
namespace Collective;

return ['title' => 'Somebody likes something of mine', 'icon' => 'heart', 'order' => 4, 'on' => 'like', 'mail' => 'daily', 'push' => false, 'joins' => true,
    'to' => static fn (Thing $thing, Person $person) => Link::exists($person->id, 'likes', $thing->id) ? [$thing->person] : [],
    'text' => '{actor} likes {thing}', 'many' => '{actor} and {others} like {thing}'];
