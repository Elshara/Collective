<?php
namespace Collective;

/**
 * Tells whether there is a local menu for somebody: for everybody with an account, and for visitors as soon as one has been built for them.
 *
 *     Person::current(Person::guest());
 *     Menu::at('/')->isLocal()  →  false
 *     make('toolbar', ['stands' => 'local', 'entries' => [['what' => 'page:search']], 'audience' => 'everyone'], olivia());
 *     [Menu::at('/')->isLocal(), Menu::at('/', ada())->isLocal()]  →  [true, true]
 */
return fn (Menu $menu): bool => (bool) $menu->person->id || (bool) array_filter($menu->toolbars ??= Toolbar::all($menu->person), static fn ($one) => $one->stands === 'local');
