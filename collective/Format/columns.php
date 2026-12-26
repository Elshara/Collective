<?php
namespace Collective;

/**
 * Returns the columns of a table with things of some kinds: what all have, then what is special about these.
 *
 *     array_slice(Format::columns(['product']), 0, 5)  →  ['id', 'kind', 'title', 'text', 'url']
 *     in_array('price', Format::columns(['product']), true)  →  true
 *     in_array('price', Format::columns([]), true)  →  false
 */
return function (array $kinds, bool $hasMails = false): array {
    static $known = [];
    $key = implode(',', $kinds) . ($hasMails ? '+' : '');
    if (isset($known[$key])) { return $known[$key]; }
    $columns = ['id', 'kind', 'title', 'text', 'url', 'person', 'place', 'tags', 'state', 'audience', 'language', 'published', 'changed', 'replies', 'reactions', 'views'];
    foreach ($kinds as $kind) { foreach (Kinds::exists($kind) ? Field::all($kind) : [] as $name => $field) { if (! $field->auto && ! $field->type()->is('list')) { $columns[] = $name; } } }
    if ($hasMails && in_array('person', $kinds, true)) { $columns[] = 'email'; }
    if (in_array('comment', $kinds, true)) { $columns[] = 'about'; }
    return $known[$key] = array_values(array_unique($columns));
};
