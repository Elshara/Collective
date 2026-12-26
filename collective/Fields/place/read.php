<?php
namespace Collective;

/**
 * Checks that the person may put something there. The fact "of" says what it is.
 *
 *     Person::current(ada()); $space = make('space', ['title' => 'Gardeners']); $field = new Field('place', ['type' => 'place']);
 *     $field->read((string) $space->id) === $space->id  →  true
 *     $field->read('')  →  0
 *     $secret = make('space', ['title' => 'Secret', 'audience' => 'place'], ben());
 *     $field->read((string) $secret->id)  →  throws
 *     $post = make('post', ['title' => 'Our trip']);
 *     (new Field('place', ['type' => 'place', 'of' => 'album']))->read("Our trip #$post->id") === $post->id  →  true
 *     (new Field('place', ['type' => 'place', 'of' => 'video']))->read("Our trip #$post->id")  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): int {
    $text = is_scalar($sent) ? trim((string) $sent) : '';
    if ($text === '' || $text === '0') { return 0; }
    $place = Thing::written($text);
    if (! $place || ! $place->holds() || ! Person::current()->sees($place)) { throw new Problem(t('This place was not found.'), $field->name); }
    if ($place->id === (int) $before) { return $place->id; }
    if ($field->of && ! $place->takes((string) $field->of)) { throw new Problem(t('“{place}” does not take this.', ['place' => $place->headline(60)]), $field->name); }
    if (! Person::current()->may('fill', $place)) { throw new Problem(t('You cannot post in “{place}”.', ['place' => $place->headline(60)]), $field->name); }
    return $place->id;
};
