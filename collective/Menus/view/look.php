<?php
namespace Collective;

/**
 * How everything looks for whoever is here: light or dark, large or small, in which language.
 *
 *     Person::current(ada());
 *     array_slice(array_column(Menu::at('/')->holds('view/look'), 'title'), 0, 3)  →  ['Light or dark', 'Size of the letters', 'Your language']
 */
return fn (Menu $menu): array => $menu->person->id ? [...array_values(Action::values(Actions::get('shape_me'), null, [], ['tone', 'scale', 'language'])), '-', 'run:full', 'page:settings_reading'] : [];
