<?php
namespace Collective;

/**
 * Returns what the form for a kind shows: its fields together with those that come with the program.
 *
 *     $recipe = Idea::make('kind', ['name' => 'recipe', 'title' => 'Recipe', 'plural' => 'Recipes', 'fields' => [['name' => 'minutes', 'title' => 'Minutes', 'type' => 'number']]], olivia())->save();
 *     array_column($recipe->values()['fields'], 'name')  →  ['title', 'text', 'tags', 'audience', 'place', 'language', 'minutes']
 *     array_column(Idea::make('kind', [], olivia())->values()['fields'], 'name')  →  ['title', 'text', 'tags', 'audience', 'place', 'language']
 */
return function (Idea $kind, array $values): array {
    $name = $kind->name !== '' ? $kind->name : ($kind->id ? "n$kind->id" : 'any');
    return ['fields' => Kinds::exists($name) ? Kind::asIdea($name)['fields'] : (array) $kind->fields] + $values;
};
