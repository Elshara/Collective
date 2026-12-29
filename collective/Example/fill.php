<?php
namespace Collective;

/**
 * Puts into the values of a step what the steps before have made: {topic} becomes the name or the number of it.
 *
 *     Example::fill(['kinds' => ['{topic}'], 'sort' => 'newest'], ['topic' => 'topic'])  →  ['kinds' => ['topic'], 'sort' => 'newest']
 *     [Example::fill('{page}', ['page' => 12]), Example::fill('idea:{page}', ['page' => 12]), Example::fill('{page}', [])]  →  [12, 'idea:12', null]
 *
 * What hangs on something that has been left out is left out as well, such as a condition about a question that nobody asks.
 *
 *     Example::fill(['kinds' => ['topic'], 'where' => [['{state?}', 'is', 'open'], ['price', 'filled']], 'group' => '{about?}'], [])  →  ['kinds' => ['topic'], 'where' => [['price', 'filled']]]
 *     Example::fill('A text with {words} in it', [])  →  'A text with {words} in it'
 */
return function (mixed $value, array $made): mixed {
    if (is_array($value)) {
        $filled = array_map(static fn ($one) => Example::fill($one, $made), $value);
        $isBroken = array_is_list($value) && array_filter($value, 'is_scalar') === $value && in_array(null, $filled, true);
        $filled = array_filter($filled, static fn ($one) => $one !== null);
        return $isBroken ? null : (array_is_list($value) ? array_values($filled) : $filled);
    }
    if (! is_string($value) || ! str_contains($value, '{')) { return $value; }
    if (preg_match('/^\{(\w+)\??\}$/D', $value, $match)) { return $made[$match[1]] ?? null; }
    return preg_match('/^\w+:\{(\w+)\??\}$/D', $value, $match) ? (isset($made[$match[1]]) ? preg_replace('/\{\w+\??\}/', (string) $made[$match[1]], $value) : null) : $value;
};
