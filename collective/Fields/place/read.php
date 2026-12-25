<?php
namespace Collective;

/**
 * Checks that the person may post in the place.
 *
 *     Person::current(ada()); $space = make('space', ['title' => 'Gardeners']); $field = new Field('place', ['type' => 'place']);
 *     $field->read((string) $space->id) === $space->id  →  true
 *     $field->read('')  →  0
 *     $secret = make('space', ['title' => 'Secret', 'audience' => 'place'], ben());
 *     $field->read((string) $secret->id)  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): int {
    $text = is_scalar($sent) ? trim((string) $sent) : '';
    if ($text === '' || $text === '0') { return 0; }
    $place = Thing::written($text);
    if (! $place || ! ($place instanceof Space || $place->word()->holds || $place->word()->collects_links)) { throw new Problem(t('This place was not found.'), $field->name); }
    if ($place->id !== (int) $before && ! Person::current()->may('fill', $place)) { throw new Problem(t('You cannot post in “{place}”.', ['place' => $place->headline()]), $field->name); }
    return $place->id;
};
