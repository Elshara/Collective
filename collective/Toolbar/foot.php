<?php
namespace Collective;

/**
 * Makes the foot of every page from the toolbars that stand there: plain lists of links, each with a name. Without one, there is no foot.
 *
 *     Toolbar::foot(Menu::at('/'))->isEmpty()  →  true
 *     $rules = make('page', ['title' => 'Rules', 'name' => 'rules'], olivia());
 *     make('toolbar', ['title' => 'About us', 'stands' => 'foot', 'entries' => [['what' => "idea:$rules->id"]], 'audience' => 'everyone'], olivia());
 *     [str_contains(Toolbar::foot(Menu::at('/')), '<nav aria-label="About us"'), str_contains(Toolbar::foot(Menu::at('/')), 'href="/rules"')]  →  [true, true]
 */
return function (Menu $menu): Html {
    $lists = [];
    foreach (Toolbar::at($menu, 'foot') as $one) {
        $entries = array_filter(Toolbar::entries($one, $menu), 'is_array');
        if ($entries) { $lists[] = Html::nav(['aria-label' => $one->headline(60), 'data-toolbar' => $one->id], Html::ul(array_map(static fn ($entry) => Html::li(Toolbar::tool($menu, $entry, $one->style ?: 'words')), array_values($entries)))); }
    }
    return $lists ? Html::footer(['class' => 'foot', 'data-is' => hash('crc32b', (string) Html::join($lists))], $lists) : Html::raw('');
};
