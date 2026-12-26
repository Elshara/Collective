<?php
namespace Collective;

return ['title' => 'Where?', 'about' => 'A place, or a space in this network', 'icon' => 'map-pin', 'order' => 5, 'says' => 'where, where to, from where', 'after' => 'in, at, near, from, into, beside, through, around',
    'offers' => static function (): array {
        $me = Person::current()->id;
        return $me ? array_values(array_map(static fn ($one) => $one->title, array_filter(Idea::many(array_slice(Link::targets($me, 'member'), 0, 40)), static fn ($one) => $one->kind === 'space' && $one->state === 'public'))) : [];
    }];
