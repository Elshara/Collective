<?php
namespace Collective;

/**
 * Makes the menu that stands at the top of a page. What a button holds opens right below it, in the page (see Scripts/bar.js);
 * without scripts, it is a page of its own. Where there is nothing to choose, there is no menu.
 *
 *     Person::current(ada()); $html = (string) Menu::bar(new Page(Pages::get('home')));
 *     [substr_count($html, 'class="menu-way"'), substr_count($html, 'data-opens'), str_contains($html, 'aria-label="Menu"')]  →  [3, 3, true]
 *     Person::current(Person::guest()); $page = new Page(Pages::get('home')); $page->isDoor = true;
 *     Menu::bar($page)->isEmpty()  →  true
 */
return function (Page $page): Html {
    $ways = Menu::ways($page);
    if (! $ways) { return Html::raw(''); }
    return Html::div(['class' => 'menu-bar', 'data-does' => 'bar'], Html::nav(['aria-label' => t('Menu')], Html::ul(['class' => 'menu-ways'], array_map(static function ($way) use ($page) {
        $isHere = strtok($way[0], '?') === $page->path;
        return Html::li(Html::a(['href' => $way[0], 'class' => 'menu-way', 'data-opens' => $way[3] && ! $isHere, 'aria-current' => $isHere ? 'page' : null, 'rel' => $way[3] ? null : 'nofollow'], Icon::show($way[2]), Html::span($way[1])));
    }, $ways))));
};
