<?php
namespace Collective;

/**
 * Returns whether a name means something already, so that no field of somebody's own can have it: otherwise a field called
 * "person" could change who has written something. For the name of a new field, its type is given as well: what a kind of
 * the program calls one of its fields is free only for the same type, because then it means the same. What has a "spot"
 * can be shown on a map.
 *
 *     array_map(fn ($name) => Field::taken($name), ['person', 'state', 'pinned', 'role', 'kind', 'about', 'data', 'title', '_new', 'upload_x', 'text_format'])  →  [true, true, true, true, true, true, true, true, true, true, true]
 *     [Field::taken('minutes'), Field::taken('spot'), Field::taken('spot', 'spot'), Field::taken('spot', 'line')]  →  [false, false, false, true]
 */
return function (string $name, ?string $type = null): bool {
    static $names = null, $types = [];
    if ($names === null) {
        $names = array_flip(array_merge(Page::WORDS, Idea::INNER, array_keys(Idea::COLUMNS), array_keys(get_class_vars(Idea::class)), array_keys(Kinds::get('any')->facts['fields'])));
        foreach (Reader::names('Kinds') as $kind) { foreach (array_filter(Reader::facts('Kinds', $kind)['fields'] ?? []) as $id => $facts) { $types[$id][] = $facts['type'] ?? 'line'; } }
    }
    return isset($names[$name]) || preg_match('/^(_|upload_)|_format$/', $name) === 1 || $type !== null && isset($types[$name]) && ! in_array($type, $types[$name], true);
};
