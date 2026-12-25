<?php
namespace Collective;

/**
 * Makes a name for something in the program from a title: letters, digits and underscores.
 *
 *     Text::name('Price per kilo (€)')  →  'price_per_kilo'
 *     Text::name('42')  →  'n42'
 */
return function (string $title, int $length = 40): string {
    $name = str_replace('-', '_', Text::slug($title, $length));
    return $name === '' || ctype_digit($name[0]) ? "n$name" : $name;
};
