<?php
namespace Collective;

/**
 * Returns the menu at the top as it is without anybody's doing, as the rows of a toolbar: with them begins whoever wants to put it together anew.
 *
 *     Person::current(ada());
 *     array_column(Toolbar::usual(), 'what')  →  ['menu:file', 'menu:edit', 'menu:view', 'menu:actions', 'menu:people', 'menu:settings', 'menu:help']
 */
return fn (): array => array_map(static fn ($name) => ['what' => "menu:$name"], array_keys(Menu::at()->titles()));
