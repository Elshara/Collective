<?php
namespace Collective;

/**
 * Makes the bar at the top of every page, with the titles of the menus. What each holds is fetched as soon as somebody comes near it (see Scripts/bar.js). Without
 * scripts, each title leads to a page with the same; on small screens, one button opens them all. The letter that is marked opens a menu together with Alt.
 *
 *     Person::current(ada());
 *     $html = (string) Menu::bar(new Page(Pages::get('home')));
 *     [str_contains($html, '<a href="/menu/file?of=%2F" class="menu-way" data-menu="file" data-letter="f"><span><u>F</u>ile</span></a>'), substr_count($html, 'data-menu=')]  →  [true, 7]
 *     Person::current(Person::guest());
 *     $page = new Page(Pages::get('home')); $page->isDoor = true;
 *     Menu::bar($page)->isEmpty()  →  true
 */
return function (Page $page): Html {
    $menu = Menu::at(Menu::of($page));
    $titles = $menu->titles();
    $doors = Menu::doors($page);
    if (! $titles && ! $doors) { return Html::raw(''); }
    $marked = static function (string $title, string $letter): array {
        $at = $letter === '' ? false : mb_stripos($title, $letter);
        return $at === false ? [$title] : [mb_substr($title, 0, $at), Html::u(mb_substr($title, $at, 1)), mb_substr($title, $at + 1)];
    };
    $new = $menu->person->id ? Notice::count($menu->person) + Chat::unread($menu->person) : 0;
    return Html::div(['class' => 'menu-bar', 'data-does' => 'bar', 'data-of' => $menu->of ?: null, 'data-keys' => implode(' ', Menu::keys())], Html::nav(['aria-label' => t('Menu')],
        $titles ? Html::ul(['class' => 'menu-ways'], array_map(static fn ($name, $one) => Html::li(Html::a(['href' => $menu->address($name), 'class' => 'menu-way', 'data-menu' => $name, 'data-letter' => $one['letter']], Html::span($marked($one['title'], $one['letter'])),
            $name === 'people' && $menu->person->id ? Html::span($new ?: '', ['class' => 'badge', 'data-counts' => 'all', 'hidden' => ! $new]) : null)), array_keys($titles), $titles)) : null,
        $titles ? Html::a(['href' => $menu->address(), 'class' => 'menu-way menu-all', 'data-does' => 'ask'], Icon::show('menu'), t('Menu')) : null,
        $doors ? Html::ul(['class' => 'menu-doors'], array_map(static fn ($door) => Html::li(Html::a(['href' => $door[0], 'class' => 'menu-way', 'rel' => 'nofollow', 'aria-current' => strtok($door[0], '?') === $page->path ? 'page' : null], Icon::show($door[2]), Html::span($door[1]))), $doors)) : null));
};
