<?php
namespace Collective;

/**
 * Shows where a function stands in the menus, above the page that it opens. Each step leads back into the menu: it comes down there, with the keyboard on the way to this
 * function; without scripts, it is the page of that menu. So whoever has not come from there finds it the next time. A function that stands nowhere shows nothing.
 *
 *     Person::current(ada());
 *     $menu = Menu::at('/photos');
 *     $html = (string) Menu::crumbs($menu->path('add:event'));
 *     [strip_tags($html), str_contains($html, '<a href="/menu/file/new?of=%2Fphotos" data-does="returns" data-returns="menu:file menu:file/new add:event">New</a>'), str_contains($html, 'data-returns="menu:file menu:file/new">File</a>')]  →  ['File › New', true, true]
 *     Menu::crumbs($menu->path('page:nonsense'))->isEmpty()  →  true
 *     Person::current(olivia());
 *     $html = (string) Menu::crumbs(Menu::at('/')->path('menu:build/example/forum'));
 *     [strip_tags($html), str_contains($html, '<a href="/menu/build/examples?of=%2F#at-To-talk" data-does="returns" data-returns="menu:build menu:build/examples To%20talk menu:build/example/forum">To talk</a>')]  →  ['Build › Examples › To talk', true]
 */
return function (array $path): Html {
    $before = array_slice($path, 0, -1);
    if (! $before) { return Html::raw(''); }
    // What only keeps others together has no page of its own: it is a part of that of the menu in which it stands
    $page = static function (int $n) use ($before): string {
        for ($at = $n; $at >= 0 && empty($before[$at]['address']); $at--);
        return ($before[$at]['address'] ?? '') . ($at === $n ? '' : '#' . Menu::anchor(Menu::says($before[$n])));
    };
    $steps = array_map(static fn ($n, $one) => Html::a($one['title'], ['href' => $page($n), 'data-does' => 'returns', 'data-returns' => Menu::returns(array_slice($path, 0, $n + 2))]), array_keys($before), $before);
    return Html::nav(['class' => 'crumbs', 'aria-label' => t('Where it stands in the menu')], Html::join($steps, ' › '));
};
