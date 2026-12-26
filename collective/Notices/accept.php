<?php
namespace Collective;

return ['title' => 'A space lets me in', 'icon' => 'user-check', 'order' => 32, 'on' => 'accept', 'group' => 'Spaces', 'mail' => 'now',
    'to' => static fn (Idea $idea) => [$idea->id], 'about' => static fn (Idea $idea, array $values) => Idea::get((int) ($values['place'] ?? 0)), 'text' => 'Welcome to {idea}'];
