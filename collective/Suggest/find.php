<?php
namespace Collective;

/**
 * Finds things by the beginning of a name or by words in the title, for fields that offer answers while somebody types.
 *
 *     make('post', ['title' => 'Red roses']); make('post', ['title' => 'Blue violets']);
 *     array_map(fn ($thing) => $thing->title, array_values(Suggest::find('ros', ['post'], 5, ada())))  →  ['Red roses']
 *     array_map(fn ($thing) => $thing->name, array_values(Suggest::find('be', ['person'], 5, ada())))  →  ['ben']
 */
return function (string $words, array $kinds, int $most = 8, ?Person $person = null): array {
    $words = trim(mb_substr($words, 0, 100));
    if ($words === '') { return []; }
    $isPerson = $kinds === ['person'];
    $where = $isPerson ? ['any', [['name', 'starts', ltrim($words, '@')], ['title', 'contains', $words]]] : ['title', 'contains', $words];
    return (new Find(['kinds' => $kinds, 'where' => [$where], 'sort' => 'popular'], $person))->things($most);
};
