<?php
namespace Collective;

/**
 * Returns the fields by which a list can be filtered: name => Field. Those that every idea has come first, then those of
 * the kinds in the list.
 *
 *     $names = array_keys((new View(['kinds' => ['event']]))->fields());
 *     [in_array('person', $names, true), in_array('time', $names, true), in_array('seats', $names, true)]  →  [true, true, false]
 *     array_keys((new View(['kinds' => ['event'], 'filters' => ['price']]))->fields())  →  ['price']
 */
return function (View $view): array {
    $kinds = (array) ($view->facts['kinds'] ?? []) ?: array_keys(Kind::used());
    $fields = $view->facts['fields'] ?? [];
    if (count($kinds) > 1) { $fields['kind'] = ['type' => 'choice', 'title' => 'What it is', 'options' => array_combine($kinds, array_map(static fn ($kind) => Kinds::find($kind)?->called('One') ?? $kind, $kinds))]; }
    if (empty($view->facts['person']) && $kinds !== ['person']) { $fields['person'] = ['type' => 'person', 'title' => 'Made by']; }
    if (empty($view->facts['place']) && ! array_diff($kinds, array_keys(Kind::used()))) { $fields['place'] = ['type' => 'place', 'title' => 'Space or album']; }
    $fields += ['published' => ['type' => 'moment', 'title' => $kinds === ['person'] ? 'Joined on' : 'Published on'], 'active' => ['type' => 'moment', 'title' => 'Last activity']];
    $list = Field::list($fields);
    foreach ($kinds as $kind) {
        foreach (Field::all($kind) as $name => $field) { if (($field->filter || $name === 'tags') && ! $field->inner && ! isset($list[$name])) { $list[$name] = $field; } }
    }
    $list += Field::list(['replies' => ['type' => 'number', 'title' => 'Number of comments'], 'reactions' => ['type' => 'number', 'title' => 'Number of reactions']]);
    if (isset($view->facts['filters'])) { $all = $list + Field::all($kinds[0] ?? 'any'); $list = array_intersect_key(array_replace(array_flip((array) $view->facts['filters']), $all), array_flip((array) $view->facts['filters'])); }
    return array_filter($list, static fn ($field) => $field instanceof Field && ! $field->computed);
};
