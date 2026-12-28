<?php
namespace Collective;

/**
 * Returns the space or album in which a record belongs: the one that was chosen for everything, the one that has the same
 * name here, or a new one if the person wants that. Null: nowhere in particular.
 *
 *     $roses = make('space', ['title' => 'Roses', 'name' => 'roses'], ada());
 *     $import = make('import', ['format' => 'telegram', 'options' => ['spaces' => 'make']], ada());
 *     [$import->where(['place' => 'Roses'])->id === $roses->id, $import->where([]), $import->where(['place' => ['title' => 'Tulips']])->title]  →  [true, null, 'Tulips']
 *     $import->where(['place' => ['title' => 'Tulips']])->person === ada()->id  →  true
 *     make('import', ['options' => ['spaces' => 'tags']])->where(['place' => 'Lilies'])  →  null
 *     make('import', ['options' => ['place' => $roses->id]])->where(['place' => 'Lilies'])->id === $roses->id  →  true
 */
return function (Import $import, array $record): ?Idea {
    $options = (array) $import->options;
    if (! empty($options['place'])) { return Idea::get((int) $options['place']); }
    $place = $record['place'] ?? null;
    // The space itself may have come along
    if (is_array($place) && isset($place['id']) && ($came = $import->earlier((string) $place['id'])) instanceof Space) { return $came; }
    $title = Input::clean((string) (is_array($place) ? $place['title'] ?? $place['name'] ?? '' : $place));
    if ($title === '' || ($options['spaces'] ?? 'tags') !== 'make' && is_array($place)) { return null; }
    $person = $import->author();
    $key = 'place ' . (is_array($place) && isset($place['id']) ? $place['id'] : $title);
    $found = $import->earlier($key) ?? Idea::called('space', is_array($place) ? (string) ($place['name'] ?? Text::slug($title)) : Text::slug($title));
    if ($found && $person->may('fill', $found)) { return $found; }
    if (($options['spaces'] ?? 'tags') !== 'make' || ! $person->may('publish', Idea::make('space', [], $person))) { return null; }
    $audience = (string) ($options['audience'] ?? '') ?: Network::audience();
    $space = Idea::make('space', ['title' => $title, 'came' => $import->id, 'was' => [$import->key($key)], 'audience' => $audience, 'contents' => in_array($audience, ['everyone', 'members'], true) ? $audience : 'insiders'], $person);
    $import->count('spaces');
    return $space->save();
};
