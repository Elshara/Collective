<?php
namespace Collective;

/**
 * Returns the name that a new format gets in the program, or null if there is one here already that is called like this. What lies on the shelf keeps its name.
 *
 *     Kind::blank();
 *     [Kind::nameFor('Recipe'), Kind::nameFor('Topic'), Kind::nameFor('3 wishes')]  →  ['recipe', 'own_topic', 'own_3_wishes']
 *     $make = static fn (string $title) => Action::run('shape', null, ['title' => $title, 'like' => 'post'], olivia());
 *     [$make('Topic')->isGood(), Kind::nameFor('Topic'), $make('Topic')->problems]  →  [true, null, ['title' => 'This name is taken already.']]
 */
return function (string $title): ?string {
    $name = strtr(Text::slug($title), '-', '_');
    if ($name === '' || ctype_digit($name[0])) { $name = 'own_' . ($name ?: bin2hex(random_bytes(3))); }
    if (isset(Kind::library()[$name])) { $name = "own_$name"; }
    return Kinds::exists($name) ? null : $name;
};
