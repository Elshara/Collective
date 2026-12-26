<?php
namespace Collective;

/**
 * Makes the plural of an English name. The word that changes is the one before "of", "to" and the like.
 *
 *     $many = Names::get('many')->part('en');
 *     array_map(static fn ($one) => $many(['one' => $one]), ['photo', 'story', 'quiz', 'box', 'person', 'toy', 'analysis', 'shelf', 'hero', 'series', 'status', 'FAQ'])  →  ['photos', 'stories', 'quizzes', 'boxes', 'people', 'toys', 'analyses', 'shelves', 'heroes', 'series', 'statuses', 'FAQs']
 *     array_map(static fn ($one) => $many(['one' => $one]), ['kind of content', 'place to share', 'blog entry'])  →  ['kinds of content', 'places to share', 'blog entries']
 */
return function (array $names): string {
    [$head, $rest] = preg_split('/(?= (?:of|to|for|in|on|at|by|from|with|that|who|about)\b)/u', (string) ($names['one'] ?? ''), 2) + ['', ''];
    if (! preg_match('/^(.*?)([^\s-]+)$/su', $head, $match)) { return $head . $rest; }
    $word = $match[2];
    $lower = mb_strtolower($word);
    $many = Name::irregular('nouns')[$lower] ?? match (true) {
        (bool) preg_match('/sis$/', $lower) => substr($word, 0, -2) . 'es',
        (bool) preg_match('/(?:s|x|z|ch|sh)$/', $lower) => $word . 'es',
        (bool) preg_match('/[^aeiou]y$/', $lower) => substr($word, 0, -1) . 'ies',
        default => $word . 's',
    };
    return $match[1] . $many . $rest;
};
