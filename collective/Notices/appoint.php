<?php
namespace Collective;

return ['title' => 'I get a task in a space', 'icon' => 'user-cog', 'order' => 34, 'on' => 'appoint', 'group' => 'Spaces', 'mail' => 'now',
    'to' => static fn (Thing $thing) => [$thing->id], 'about' => static fn (Thing $thing, array $values) => Thing::get((int) ($values['place'] ?? 0)), 'text' => 'You have a new task in {thing}'];
