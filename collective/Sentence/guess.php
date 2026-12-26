<?php
namespace Collective;

/**
 * Works out what a blank asks from the words before and after it.
 *
 *     Sentence::guess('I want to learn it together with', 'soon')  →  'who'
 *     Sentence::guess('Let us meet on', '')  →  'when'
 *     Sentence::guess('Today I ran', 'km')  →  'how_much'
 *     Sentence::guess('It costs about €', '')  →  'how_much'
 *     Sentence::guess('My favourite flower is', 'and')  →  'what'
 */
return function (string $before, string $after = ''): string {
    static $known = [];
    $code = Text::language();
    if (! isset($known[$code])) {
        $known[$code] = [];
        foreach (Questions::all() as $name => $question) {
            foreach (array_unique([(string) $question->after, t((string) $question->after)]) as $list) { foreach (preg_split('/\s*,\s*/u', $list, -1, PREG_SPLIT_NO_EMPTY) as $one) { $known[$code][mb_strtolower($one)] ??= $name; } }
        }
        uksort($known[$code], static fn ($a, $b) => mb_strlen((string) $b) <=> mb_strlen((string) $a));
        $units = 'km, kilometres, kilometers, miles, m, metres, meters, steps, kg, g, grams, pounds, l, litres, liters, cups, glasses, %, percent, €, $, £, ¥, hours, minutes, seconds, days, weeks, months, years, years old, times, pages, points, people, degrees, °C, °F';
        $known["$code units"] = array_map('mb_strtolower', preg_split('/\s*,\s*/u', $units . ',' . t($units), -1, PREG_SPLIT_NO_EMPTY));
    }
    $after = mb_strtolower(trim($after));
    foreach ($known["$code units"] as $unit) { if (str_starts_with($after, $unit) && ! preg_match('/^[\p{L}\p{N}]/u', mb_substr($after, mb_strlen($unit))) ) { return 'how_much'; } }
    if (preg_match('/[€$£¥₹₿]\s*$/u', $before)) { return 'how_much'; }
    foreach ($known[$code] as $word => $name) { if (preg_match('/(?<![\p{L}\p{N}])' . preg_quote((string) $word, '/') . '$/iu', trim($before))) { return $name; } }
    return 'what';
};
