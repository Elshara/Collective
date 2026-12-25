<?php
namespace Collective;

/**
 * Returns where the database finds a field, and what sort of values it has: text, number, time, person, place, list.
 *
 *     Find::source('title')  →  ['column' => 't.title', 'type' => 'text']
 *     Find::source('published')  →  ['column' => 't.published', 'type' => 'time']
 *     Find::source('price')  →  ['column' => null, 'type' => 'number']
 *     Find::source('colour')  →  ['column' => null, 'type' => 'text']
 */
return function (string $field): array {
    $types = ['person' => 'person', 'place' => 'place', 'created' => 'time', 'changed' => 'time', 'published' => 'time', 'active' => 'time', 'ends' => 'time'];
    if (array_key_exists($field, Thing::COLUMNS)) { return ['column' => "t.$field", 'type' => $types[$field] ?? (is_string(Thing::COLUMNS[$field]) ? 'text' : 'number')]; }
    if ($field === 'me') { return ['column' => null, 'type' => 'done']; }
    foreach (Kinds::all() as $kind) {
        $of = Field::all($kind->name)[$field] ?? null;
        if ($of) { return ['column' => null, 'type' => $of->type()->is('date') ? 'time' : ($of->type()->is('yes') ? 'yes' : ($of->number ? 'number' : 'text'))]; }
    }
    return ['column' => null, 'type' => 'text'];
};
