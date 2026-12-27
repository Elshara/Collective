<?php
namespace Collective;

/**
 * Returns the questions that a draft still needs before others can see it: name => Field.
 *
 *     Person::current(ada());
 *     array_keys(Talk::missing(Talk::begin(Kinds::get('event'), 'Picnic')))  →  ['time']
 *     Talk::missing(Talk::begin(Kinds::get('post'), 'Hello'))  →  []
 */
return function (Idea $idea): array {
    $values = array_filter(array_map(static fn ($name) => $idea->$name, array_combine($names = array_keys(Field::askedIn($idea->kind, Idea::get($idea->place))), $names)), static fn ($value) => ! in_array($value, [null, '', []], true));
    return Command::missing(Actions::get('publish'), [], ['kind' => $idea->kind, 'place' => $idea->place ?: null] + $values);
};
