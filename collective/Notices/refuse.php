<?php
namespace Collective;

return ['title' => 'A space does not let me in', 'icon' => 'user-x', 'order' => 33, 'on' => 'refuse', 'group' => 'Spaces', 'required' => true, 'hidden' => true,
    'to' => static fn (Thing $thing) => [$thing->id], 'about' => static fn (Thing $thing, array $values) => Thing::get((int) ($values['place'] ?? 0)), 'text' => 'You are not a member of {thing}', 'why' => true];
