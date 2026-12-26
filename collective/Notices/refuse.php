<?php
namespace Collective;

return ['title' => 'A space does not let me in', 'icon' => 'user-x', 'order' => 33, 'on' => 'refuse', 'group' => 'Spaces', 'required' => true, 'hidden' => true,
    'to' => static fn (Idea $idea) => [$idea->id], 'about' => static fn (Idea $idea, array $values) => Idea::get((int) ($values['place'] ?? 0)), 'text' => 'You are not a member of {idea}', 'why' => true];
