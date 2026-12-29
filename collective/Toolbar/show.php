<?php
namespace Collective;

/**
 * Shows a toolbar as a row. It has a name for those who listen, and is worked like that of a program: one stop for the keyboard, and the arrows go from one function
 * to the next (see Scripts/toolbar.js). Without scripts, each function is a link or a button. If nothing of it is possible at the moment, there is no row.
 *
 *     Person::current(ada());
 *     $toolbar = make('toolbar', ['title' => 'Mine', 'stands' => 'top', 'entries' => [['what' => 'page:search'], ['what' => 'deed:edit']]], ada());
 *     $row = Toolbar::show($toolbar, Menu::at('/'));
 *     [str_contains($row, 'role="toolbar"'), str_contains($row, 'aria-label="Mine"'), substr_count($row, 'data-key=')]  →  [true, true, 1]
 *     Toolbar::show(make('toolbar', ['stands' => 'top', 'entries' => [['what' => 'deed:edit']]], ada()), Menu::at('/'))->isEmpty()  →  true
 */
return function (Idea $toolbar, Menu $menu): Html {
    $entries = Toolbar::entries($toolbar, $menu);
    if (! $entries) { return Html::raw(''); }
    $style = in_array($toolbar->style, ['words', 'pictures'], true) ? $toolbar->style : 'both';
    return Html::div(['class' => ['toolbar', "has-$style"], 'role' => 'toolbar', 'aria-label' => $toolbar->headline(60), 'data-does' => 'toolbar', 'data-toolbar' => $toolbar->id], array_map(static fn ($entry) => Toolbar::tool($menu, $entry, $style), $entries));
};
