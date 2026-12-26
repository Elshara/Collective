<?php
namespace Collective;

/**
 * Returns the places in which the current person can put something: number => title. The fact "of" says what is to be put
 * there. See Person/shelves.php.
 *
 *     Person::current(ada()); $space = make('space', ['title' => 'Gardeners', 'offers' => ['post']]); $album = make('album', ['title' => 'Slugs', 'place' => $space->id]);
 *     (new Field('place', ['type' => 'place']))->options()  →  ['' => 'My page', $album->id => 'Slugs · Album · Gardeners', $space->id => 'Gardeners · Space']
 *     (new Field('place', ['type' => 'place', 'of' => 'photo']))->options()  →  ['' => 'My page', $album->id => 'Slugs · Album · Gardeners']
 */
return function (Field $field): array {
    $person = Person::current();
    return $person->id ? ['' => t('My page')] + array_map(static fn ($place) => $place->inFull(), $person->shelves(array_filter([(string) $field->of]))) : [];
};
