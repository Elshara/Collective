<?php
namespace Collective;

/**
 * Makes the name for something that people add to the program: a kind, a role, a measure. It comes from the title and
 * stays when the title changes. A name that is known already gets a number.
 *
 *     [Name::free('Kinds', 'Cooking recipe'), Name::free('Kinds', 'Photo'), Name::free('Roles', 'Head gardener')]  →  ['cooking_recipe', 'photo_2', 'head_gardener']
 *     make('kind', ['title' => 'Recipe', 'plural' => 'Recipes', 'state' => 'hidden']);
 *     Name::free('Kinds', 'Recipe')  →  'recipe_2'
 */
return function (string $folder, string $title): string {
    $words = __NAMESPACE__ . "\\$folder";
    $name = $of = Text::name($title);
    for ($n = 2; $words::exists($name) || Idea::called((string) $words::MADE, $name); $n++) { $name = "{$of}_$n"; }
    return $name;
};
