<?php
namespace Collective;

/**
 * Guesses the name of several from the name of one, as English does it. Everybody can change it afterwards.
 *
 *     [Kind::plural('Recipe'), Kind::plural('Diary'), Kind::plural('Box'), Kind::plural('Day')]  →  ['Recipes', 'Diaries', 'Boxes', 'Days']
 */
return function (string $title): string {
    if (preg_match('/(?:s|x|z|ch|sh)$/i', $title)) { return "{$title}es"; }
    return preg_match('/[^aeiou]y$/i', $title) ? mb_substr($title, 0, -1) . 'ies' : "{$title}s";
};
