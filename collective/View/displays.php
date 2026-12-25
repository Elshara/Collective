<?php
namespace Collective;

/**
 * Returns the forms in which a list can be shown: name => Word. Which ones make sense depends on what is in it.
 *
 *     array_keys((new View(['displays' => ['table', 'cards']]))->displays())  →  ['table', 'cards']
 *     [isset((new View(['kinds' => ['photo']]))->displays()['calendar']), isset((new View(['kinds' => ['event']]))->displays()['calendar'])]  →  [false, true]
 */
return function (View $view): array {
    if (isset($view->facts['displays'])) { return array_filter(array_combine((array) $view->facts['displays'], array_map([Displays::class, 'find'], (array) $view->facts['displays']))); }
    $kinds = (array) ($view->facts['kinds'] ?? []) ?: array_keys(Kind::used());
    $types = [];
    foreach ($kinds as $kind) { foreach (Field::all($kind) as $field) { $types[$field->type()->name] = true; if ($field->type()->is('files')) { $types['files'] = true; } } }
    $displays = array_filter(Displays::all(), static fn ($display) => ! $display->inner && (! $display->for || array_intersect((array) $display->for, $kinds)) && (! $display->needs || array_intersect((array) $display->needs, array_keys($types))));
    uasort($displays, static fn ($a, $b) => $a->order <=> $b->order);
    return $displays;
};
