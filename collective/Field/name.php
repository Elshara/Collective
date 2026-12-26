<?php
namespace Collective;

/**
 * Makes the name under which the program keeps a field, of the title that somebody has given it. The function says whether
 * a name is still free for a field of this type.
 *
 *     Field::name('Cooking time')  →  'cooking_time'
 *     [Field::name('Person'), Field::name('Price'), Field::name('Price', 'money')]  →  ['person_2', 'price_2', 'price']
 *     Field::name('Größe (cm)')  →  'grosse_cm'
 *     [Field::name('3 wishes'), Field::name('***')]  →  ['n3_wishes', 'n']
 *     Field::name('Size', 'line', fn ($name) => $name !== 'size')  →  'size_2'
 */
return function (string $title, string $type = 'line', ?callable $isFree = null): string {
    $isFree ??= static fn (string $name, string $type): bool => ! Field::taken($name, $type);
    $name = Text::name($title);
    for ($n = 2, $try = $name; ! $isFree($try, $type); $n++) { $try = "{$name}_$n"; }
    return $try;
};
