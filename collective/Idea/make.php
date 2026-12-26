<?php
namespace Collective;

/**
 * Starts a new idea, which exists only when save() has been called. Values that are not given come from the kind.
 *
 *     Idea::make('post', ['title' => 'Roses'])->state  →  'public'
 *     Idea::make('post', ['title' => 'Roses', 'colour' => 'red'])->colour  →  'red'
 *     Idea::make('post')->id  →  0
 */
return function (string $kind, array $values = [], ?Person $person = null): Idea {
    $idea = Idea::from(['kind' => $kind]);
    $idea->person = $person ? $person->id : Person::current()->id;
    foreach ((array) Kinds::find($kind)?->starts as $name => $value) { $idea->$name = $value; }
    foreach ($values as $name => $value) { $idea->$name = $value; }
    return $idea;
};
