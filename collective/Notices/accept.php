<?php
namespace Collective;

return ['title' => 'A space lets me in', 'icon' => 'user-check', 'order' => 32, 'on' => 'accept', 'group' => 'Spaces', 'mail' => 'now',
    'to' => static fn (Thing $thing) => [$thing->id], 'about' => static fn (Thing $thing, array $values) => Thing::get((int) ($values['place'] ?? 0)), 'text' => 'Welcome to {thing}'];
