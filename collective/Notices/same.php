<?php
namespace Collective;

return ['title' => 'Somebody says the same as I do', 'icon' => 'users', 'order' => 9, 'on' => 'fill_in', 'mail' => 'daily', 'about' => 'self',
    'to' => static function (Idea $answer): array {
        $source = Idea::get((int) (((array) $answer->fills)[0] ?? 0));
        if ($answer->state !== 'public' || ! $source || $source->seen_by === 'me') { return []; }
        // Those who write the sentence hear of every answer anyway
        return array_diff(array_map(static fn ($one) => $one[0]->person, array_filter(Sentence::kin($answer, 20), static fn ($one) => (bool) $one[1])), [$source->person]);
    },
    'text' => '{actor} says the same as you: {idea}'];
