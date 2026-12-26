<?php
namespace Collective;

return ['title' => 'Somebody fills in a sentence of mine', 'icon' => 'text-cursor-input', 'order' => 2, 'on' => 'fill_in', 'mail' => 'daily', 'joins' => true,
    // Whoever has written the sentence hears of it, and whoever has filled in a part of it before
    'about' => static fn (Idea $answer): ?Idea => Idea::get((int) (((array) $answer->fills)[0] ?? 0)),
    'to' => static fn (Idea $answer): array => $answer->state === 'public' ? array_map(static fn ($id) => Idea::get((int) $id)?->person, (array) $answer->fills) : [],
    'text' => '{actor} has filled in: {idea}', 'many' => '{actor} and {others} have filled in: {idea}'];
