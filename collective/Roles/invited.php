<?php
namespace Collective;

return ['title' => 'People who were chosen', 'about' => 'People whom the author has mentioned or added', 'icon' => 'mail', 'order' => 35,
    'fits' => static fn (Person $person, Thing $thing) => $person->id && (Link::exists($thing->id, 'invites', $person->id) || $thing->gate && Link::exists($thing->gate, 'invites', $person->id))];
