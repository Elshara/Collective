<?php
namespace Collective;

return ['title' => 'Somebody shares something of mine', 'icon' => 'repeat-2', 'order' => 5, 'on' => 'share', 'joins' => true, 'about' => 'shared',
    'to' => static fn (Thing $thing) => [Thing::get((int) $thing->shared)?->person],
    'text' => '{actor} has shared {thing}', 'many' => '{actor} and {others} have shared {thing}'];
