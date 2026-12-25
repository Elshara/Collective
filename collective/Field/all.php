<?php
namespace Collective;

/**
 * Returns the fields of a kind of things in their order: name => Field. Those that all things have come from the kind
 * "any"; a kind can change them, or leave them out.
 *
 *     array_slice(array_keys(Field::all('quote')), 0, 6)  →  ['text', 'by', 'tags', 'audience', 'place', 'language']
 *     Field::all('article')['title']->title  →  'Headline'
 *     Field::all('article')['title']->most  →  250
 */
return function (string $kind): array {
    static $known = [];
    $word = Kinds::find($kind) ?? Kinds::get('any');
    $key = spl_object_id($word);
    if (isset($known[$key]) && $known[$key][0] === $word) { return $known[$key][1]; }
    $facts = $word->name === 'any' ? [] : Kinds::get('any')->facts['fields'];
    if (isset($word->facts['like']) && ($like = Kinds::find($word->facts['like']))) { $facts = Field::merge($facts, $like->facts['fields'] ?? []); }
    $facts = Field::merge($facts, $word->facts['fields'] ?? []);
    $known[$key] = [$word, Field::list($facts)];
    return $known[$key][1];
};
