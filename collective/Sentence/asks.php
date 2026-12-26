<?php
namespace Collective;

/**
 * Returns which question somebody asks with some words, or null if they are none. English words are always understood,
 * besides those of the language of the network.
 *
 *     array_map([Sentence::class, 'asks'], ['Who', 'with whom?', 'how many', 'flower', ''])  →  ['who', 'who', 'how_much', null, null]
 */
return function (string $words): ?string {
    static $known = [];
    $code = Text::language();
    if (! isset($known[$code])) {
        $known[$code] = [];
        foreach (Questions::all() as $name => $question) {
            foreach (array_unique([(string) $question->says, t((string) $question->says)]) as $list) { foreach (preg_split('/\s*,\s*/u', $list, -1, PREG_SPLIT_NO_EMPTY) as $one) { $known[$code][mb_strtolower($one)] ??= $name; } }
        }
    }
    return $known[$code][mb_strtolower(trim($words, " \t\n?"))] ?? null;
};
