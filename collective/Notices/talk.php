<?php
namespace Collective;

return ['title' => 'New comments in conversations that I follow', 'icon' => 'messages', 'order' => 2, 'on' => 'reply', 'mail' => 'daily', 'joins' => true, 'about' => 'root',
    'to' => static fn (Thing $thing) => $thing->state !== 'public' ? [] : array_diff(array_merge(Link::sources($thing->root, 'hears'), Link::sources($thing->root, 'follows')), [Thing::get($thing->parent)?->person, Thing::get($thing->root)?->person]),
    'text' => '{actor} has written something about {thing}', 'many' => '{actor} and {others} have written something about {thing}'];
