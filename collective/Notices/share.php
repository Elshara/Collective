<?php
namespace Collective;

return ['title' => 'Somebody shares something of mine', 'icon' => 'repeat-2', 'order' => 5, 'on' => 'share', 'joins' => true, 'about' => 'shared',
    'to' => static fn (Idea $idea) => [Idea::get((int) $idea->shared)?->person],
    'text' => '{actor} has shared {idea}', 'many' => '{actor} and {others} have shared {idea}'];
