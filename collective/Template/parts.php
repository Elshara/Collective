<?php
namespace Collective;

/**
 * Returns the parts of an idea that somebody has filled in: name => Field.
 *
 *     $event = make('event', ['title' => 'Tea', 'time' => ['from' => 1893456000], 'text' => ''], ada());
 *     $names = array_keys(Template::parts($event));
 *     [in_array('title', $names, true), in_array('time', $names, true), in_array('text', $names, true), in_array('place', $names, true)]  →  [true, true, false, false]
 */
return function (Idea $idea): array {
    return array_filter(Field::askedIn($idea->kind, Idea::get($idea->place)), static fn ($field) => ! $field->computed && ! $field->auto && ! $field->type()->is('hidden') && ! in_array($idea->{$field->name}, [null, '', [], 0], true) && ($idea->{$field->name} !== $field->default || $field->name === 'title'));
};
