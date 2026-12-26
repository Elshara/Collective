<?php
namespace Collective;

return ['title' => 'Somebody likes something of mine', 'icon' => 'heart', 'order' => 4, 'on' => 'like', 'mail' => 'daily', 'push' => false, 'joins' => true,
    'to' => static fn (Idea $idea, Person $person) => Link::exists($person->id, 'likes', $idea->id) ? [$idea->person] : [],
    'text' => '{actor} likes {idea}', 'many' => '{actor} and {others} like {idea}'];
