<?php
namespace Collective;

/**
 * What a visitor can begin: only what has been opened for them.
 *
 *     Person::current(Person::guest());
 *     Menu::at('/')->holds('add')  →  []
 *     welcomes('post', 'publish');
 *     array_column(Menu::at('/')->holds('add'), 'title')  →  ['Post']
 */
return fn (Menu $menu): array => array_map(static fn ($kind) => "add:$kind->name", array_values(Kind::offered()));
