<?php
namespace Collective;

/**
 * Starts a new thing, which exists only when save() has been called. Values that are not given come from the kind.
 *
 *     Thing::make('post', ['title' => 'Roses'])->state  →  'public'
 *     Thing::make('post', ['title' => 'Roses', 'colour' => 'red'])->colour  →  'red'
 *     Thing::make('post')->id  →  0
 */
return function (string $kind, array $values = [], ?Person $person = null): Thing {
    $thing = Thing::from(['kind' => $kind]);
    $thing->person = $person ? $person->id : Person::current()->id;
    foreach ((array) Kinds::find($kind)?->starts as $name => $value) { $thing->$name = $value; }
    foreach ($values as $name => $value) { $thing->$name = $value; }
    return $thing;
};
