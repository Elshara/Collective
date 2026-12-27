<?php
namespace Collective;

/**
 * Returns the idea in which an owner keeps what is different about a format. If nothing is different yet, it is begun.
 *
 *     [Kind::own(Kinds::get('photo'), olivia())->name, Kind::own(Kinds::get('photo'), olivia())->id]  →  ['photo', 0]
 *     $recipe = Idea::make('kind', ['title' => 'Recipe', 'plural' => 'Recipes'], olivia())->save();
 *     Kind::own(Kinds::get('recipe'), olivia())->id === $recipe->id  →  true
 */
return function (Word $kind, Person $person): Idea {
    return Idea::get((int) ($kind->facts['idea'] ?? 0)) ?? Idea::called('kind', $kind->name) ?? Idea::make('kind', ['name' => $kind->name, 'title' => (string) $kind->title, 'plural' => (string) $kind->plural], $person);
};
