<?php
namespace Collective;

/**
 * Returns the fields of a kind that people fill in, adapted to where the thing is to be: in a space, nobody can be chosen
 * whom the space keeps out; what is put into another thing is seen by those who see that, if nobody chooses.
 *
 *     $album = make('album', ['title' => 'Summer']); $space = make('space', ['title' => 'Gardeners']);
 *     Field::askedIn('photo', $album)['audience']->holder === $album->id  →  true
 *     Field::askedIn('photo', $space)['audience']->space === $space->id  →  true
 *     [Field::askedIn('photo')['audience']->holder, Field::askedIn('photo')['place']->of]  →  [null, 'photo']
 */
return function (string $kind, ?Thing $place = null): array {
    $fields = Field::asked($kind);
    $space = Space::around($place);
    $more = ['place' => ['of' => $kind], 'audience' => array_filter(['holder' => $place && ! $place instanceof Space ? $place->id : 0, 'space' => $space?->id])];
    foreach ($more as $name => $facts) { if (isset($fields[$name]) && $facts && ! isset($fields[$name]->facts['options'])) { $fields[$name] = new Field($name, $facts + $fields[$name]->facts); } }
    return $fields;
};
