<?php
namespace Collective;

return ['title' => 'People who were chosen', 'about' => 'People whom the author has mentioned or added', 'icon' => 'mail', 'order' => 35,
    'fits' => static fn (Person $person, Idea $idea) => $person->id && (Link::exists($idea->id, 'invites', $person->id) || $idea->gate && Link::exists($idea->gate, 'invites', $person->id))];
