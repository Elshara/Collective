<?php
namespace Collective;

return ['title' => 'Somebody answers me', 'icon' => 'message-circle', 'order' => 1, 'on' => 'reply', 'mail' => 'now', 'joins' => true, 'about' => 'root',
    'to' => static fn (Thing $thing) => $thing->state !== 'public' ? [] : [Thing::get($thing->parent)?->person, Thing::get($thing->root)?->person],
    'text' => '{actor} has answered: {thing}', 'many' => '{actor} and {others} have answered: {thing}'];
