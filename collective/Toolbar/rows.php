<?php
namespace Collective;

/**
 * Returns the rows below the menu, the same on every page, as far as something in them is possible there.
 *
 *     Person::current(ada());
 *     Toolbar::rows(Menu::at('/'))->isEmpty()  →  true
 *     make('toolbar', ['title' => 'Mine', 'stands' => 'top', 'entries' => [['what' => 'page:search']]], ada());
 *     substr_count(Toolbar::rows(Menu::at('/')), 'role="toolbar"')  →  1
 */
return function (Menu $menu): Html {
    return Html::join(array_map(static fn ($one) => Toolbar::show($one, $menu), Toolbar::at($menu, 'top')));
};
