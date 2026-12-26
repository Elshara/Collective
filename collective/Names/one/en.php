<?php
namespace Collective;

/**
 * Finds the singular of an English name, if only the plural is known.
 *
 *     $one = Names::get('one')->part('en');
 *     array_map(static fn ($many) => $one(['many' => $many]), ['administrators', 'stories', 'boxes', 'people', 'guides of the space', 'quizzes'])  →  ['administrator', 'story', 'box', 'person', 'guide of the space', 'quiz']
 */
return function (array $names): string {
    [$head, $rest] = preg_split('/(?= (?:of|to|for|in|on|at|by|from|with|that|who|about)\b)/u', (string) ($names['many'] ?? ''), 2) + ['', ''];
    if (! preg_match('/^(.*?)([^\s-]+)$/su', $head, $match)) { return $head . $rest; }
    $word = $match[2];
    $known = array_search(mb_strtolower($word), Name::irregular('nouns'), true);
    if ($known !== false) { return $match[1] . $known . $rest; }
    return $match[1] . preg_replace(['/ies$/', '/(s|x|z|ch|sh)es$/', '/(?<![su])s$/'], ['y', '$1', ''], $word, 1) . $rest;
};
