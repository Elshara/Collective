<?php
namespace Collective;

return ['title' => 'I get a task in a space', 'icon' => 'user-cog', 'order' => 34, 'on' => 'appoint', 'group' => 'Spaces', 'mail' => 'now',
    'to' => static fn (Idea $idea) => [$idea->id], 'about' => static fn (Idea $idea, array $values) => Idea::get((int) ($values['place'] ?? 0)), 'text' => 'You have a new task in {idea}'];
