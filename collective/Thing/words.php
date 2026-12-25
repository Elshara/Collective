<?php
namespace Collective;

/**
 * Returns the facts of all words of one sort that people have added on the screen: name => facts. They are things whose
 * values are the facts, so that a kind "recipe" is a thing of the kind "kind" with the address "recipe".
 *
 *     make('kind', ['name' => 'recipe', 'title' => 'Recipe', 'plural' => 'Recipes']);
 *     Thing::words('kind')['recipe']['plural']  →  'Recipes'
 *     Kinds::get('recipe')->plural  →  'Recipes'
 */
return function (string $kind, bool $forget = false): array {
    static $words = null;
    if ($forget) { $words = null; return []; }
    if ($words === null) {
        $words = [];
        if (! Config::installed()) { return []; }
        foreach (Db::all('SELECT id, kind, name, title, text, picture, person, place, data FROM {thing} WHERE state = \'public\' AND kind IN (' . Db::marks(Words::KINDS) . ') ORDER BY id', Words::KINDS) as $row) {
            $facts = (array) json_decode((string) $row['data'], true);
            $words[$row['kind']][$row['name'] !== '' ? $row['name'] : 'n' . $row['id']] = ['title' => $row['title'], 'about' => $row['text'], 'thing' => (int) $row['id'], 'person' => (int) $row['person'], 'place' => (int) $row['place']] + $facts;
        }
    }
    return $words[$kind] ?? [];
};
