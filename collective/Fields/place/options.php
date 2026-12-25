<?php
namespace Collective;

/**
 * Returns the places in which the current person can post: number => title.
 *
 *     Person::current(ada()); $space = make('space', ['title' => 'Gardeners']);
 *     (new Field('place', ['type' => 'place']))->options()[$space->id]  →  'Gardeners'
 */
return function (Field $field): array {
    $person = Person::current();
    if (! $person->id) { return []; }
    $kinds = array_keys(array_filter(Kinds::all(), static fn ($kind) => $kind->is('space') || $kind->holds && (! $field->of || in_array($field->of, (array) $kind->holds, true))));
    $rows = Db::all('SELECT * FROM {thing} t WHERE t.state = \'public\' AND t.kind IN (' . Db::marks($kinds) . ') AND (t.person = ? OR t.id IN (SELECT target FROM {link} WHERE source = ? AND relation = \'member\')) ORDER BY t.active DESC LIMIT 200', array_merge($kinds, [$person->id, $person->id]));
    $options = ['' => t('My page')];
    foreach ($rows as $row) { $options[(string) $row['id']] = $row['title']; }
    return $options;
};
