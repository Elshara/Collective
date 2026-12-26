<?php
namespace Collective;

return ['title' => 'Who?', 'about' => 'Somebody here, or anybody else', 'icon' => 'user', 'order' => 1, 'says' => 'who, whom, whose, with whom, for whom', 'after' => 'with, dear, ask, meet, thank, together with',
    'offers' => static function (): array {
        $me = Person::current()->id;
        $people = $me ? array_filter(Idea::many(array_slice(array_unique([...Link::targets($me, 'follows'), ...Link::sources($me, 'follows')]), 0, 60)), static fn ($one) => $one->kind === 'person') : [];
        return array_values(array_map(static fn ($one) => "@$one->name", $people));
    }];
