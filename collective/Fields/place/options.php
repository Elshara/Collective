<?php
namespace Collective;

/**
 * Returns the places in which the current person can put something: number => title. The fact "of" says what is to be put
 * there.
 *
 *     Person::current(ada()); $space = make('space', ['title' => 'Gardeners', 'offers' => ['post']]); $album = make('album', ['title' => 'Slugs', 'place' => $space->id]);
 *     (new Field('place', ['type' => 'place']))->options()  →  ['' => 'My page', $album->id => 'Slugs · Gardeners', $space->id => 'Gardeners']
 *     (new Field('place', ['type' => 'place', 'of' => 'photo']))->options()  →  ['' => 'My page', $album->id => 'Slugs · Gardeners']
 */
return function (Field $field): array {
    $person = Person::current();
    if (! $person->id) { return []; }
    $of = (string) $field->of;
    $kinds = array_keys(array_filter(Kinds::all(), static fn ($kind) => $kind->is('space') || $kind->attaches || $kind->holds && (! $of || in_array($of, Kind::holds($kind), true))));
    $rows = Db::all('SELECT * FROM {thing} t WHERE t.state = \'public\' AND t.kind IN (' . Db::marks($kinds) . ') AND (t.person = ? OR t.id IN (SELECT target FROM {link} WHERE source = ? AND relation IN (\'member\', \'writes\'))) ORDER BY t.active DESC, t.id DESC LIMIT 200', array_merge($kinds, [$person->id, $person->id]));
    $options = ['' => t('My page')];
    foreach ($rows as $row) {
        $place = Thing::from($row);
        if ($of && ! $place->takes($of)) { continue; }
        $in = $place->place ? Thing::get($place->place) : null;
        $options[(string) $place->id] = $place->headline(80) . ($in ? ' · ' . $in->headline(40) : '');
    }
    return $options;
};
