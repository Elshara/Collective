<?php
namespace Collective;

/**
 * Makes the bar at the top of every page, with the titles of the menus. What each holds is fetched as soon as somebody comes near it (see Scripts/bar.js). Without
 * scripts, each title leads to a page with the same; on small screens, one button opens them all. The letter that is marked opens a menu together with Alt.
 *
 *     Person::current(ada());
 *     $of = static fn (Page $page) => Menu::bar($page, Menu::at(Menu::of($page)));
 *     $html = (string) $of(new Page(Pages::get('home')));
 *     [str_contains($html, '<a href="/menu/file?of=%2F" class="menu-way" data-key="menu:file" data-letter="f" data-menu="file"><span><u>F</u>ile</span></a>'), substr_count($html, 'data-menu=')]  →  [true, 7]
 *     [str_contains($html, 'data-keys="N E Z H S Alt+/ ? P"'), str_contains($html, 'data-deeds="E"')]  →  [true, true]
 *     Person::current(Person::guest());
 *     substr_count((string) $of(new Page(Pages::get('home'))), 'data-menu=')  →  1
 *
 * Whoever has put it together themselves has their own functions there. One button leads to everything else, on every screen: nobody can lock themselves out.
 *
 *     Person::current(ada());
 *     make('toolbar', ['stands' => 'bar', 'entries' => [['what' => 'page:search'], ['what' => 'do:shape_me?step=tone']]], ada());
 *     $html = (string) $of(new Page(Pages::get('home')));
 *     [str_contains($html, 'href="/menu/file'), str_contains($html, 'href="/search'), str_contains($html, 'data-menu="do:shape_me?step=tone"'), str_contains($html, 'menu-all is-always')]  →  [false, true, true, true]
 *
 * Where nothing has been built yet, visitors have no menu: there is only the way in, and at the door itself not even that.
 *
 *     Kind::blank(); Person::current(Person::guest());
 *     $page = new Page(Pages::get('home')); $page->isDoor = true;
 *     $of($page)->isEmpty()  →  true
 */
return function (Page $page, Menu $menu): Html {
    $ways = $menu->ways();
    $doors = Menu::doors($page);
    $rows = Toolbar::rows($menu);
    if (! $ways && ! $doors && $rows->isEmpty()) { return Html::raw(''); }
    $marked = static function (string $title, string $letter): array {
        $at = $letter === '' ? false : mb_stripos($title, $letter);
        return $at === false ? [$title] : [mb_substr($title, 0, $at), Html::u(mb_substr($title, $at, 1)), mb_substr($title, $at + 1)];
    };
    $new = array_sum($menu->person->waits());
    $isOwn = (bool) Toolbar::at($menu, 'bar');
    $show = static function (array $way) use ($menu, $marked, $new): Html {
        $look = ['class' => 'menu-way', 'data-key' => $menu->key($way) ?: null, 'data-letter' => $way['letter'], 'aria-keyshortcuts' => $way['keys'] ?? null];
        $inside = Html::span($marked($way['title'], $way['letter']));
        // What holds something is pulled down; everything else does right here what it says
        if (! isset($way['branch']) && ! isset($way['holds'])) { return Html::li($menu->choice($way, $inside, $look)); }
        return Html::li(Html::a(['href' => $way['address'] ?? $menu->address('own/what', ['what' => $menu->key($way)])] + $look + ['data-menu' => $way['branch'] ?? $menu->key($way)], $inside),
            ($way['branch'] ?? '') === 'people' && $menu->person->id ? Html::span($new ?: '', ['class' => 'badge', 'data-counts' => 'all', 'hidden' => ! $new]) : null);
    };
    // Which keys take a function, and which of them are about the thing on which somebody is
    $taken = Toolbar::keys($menu) + array_flip(Menu::keys());
    [$keys, $deeds] = [implode(' ', array_keys($taken)), implode(' ', array_keys(array_filter($taken, static fn ($what) => str_starts_with($what, 'deed:'))))];
    // By these signs, a page that stays open notices that something else stands there now (see Scripts/Menu/renew.js)
    $sign = static fn (mixed $of) => hash('crc32b', (string) json_encode($of, JSON_PARTIAL_OUTPUT_ON_ERROR));
    return Html::div(['class' => 'menu-bar', 'data-does' => 'bar', 'data-of' => $menu->of ?: null, 'data-keys' => $keys, 'data-deeds' => $deeds, 'data-is' => $sign([$ways, $doors, $keys, $deeds, $isOwn])],
        $ways || $doors ? Html::nav(['aria-label' => t('Menu')],
            $ways ? Html::ul(['class' => 'menu-ways', 'data-toolbar' => $isOwn ? Toolbar::at($menu, 'bar')[0]->id : null], array_map($show, $ways)) : null,
            $ways ? Html::a(['href' => $menu->address(), 'class' => ['menu-way', 'menu-all', $isOwn ? 'is-always' : ''], 'data-does' => 'ask'], Icon::show('menu'), Html::span(t('Menu'))) : null,
            $doors ? Html::ul(['class' => 'menu-doors'], array_map(static fn ($door) => Html::li(Html::a(['href' => $door[0], 'class' => 'menu-way', 'rel' => 'nofollow', 'aria-current' => strtok($door[0], '?') === $page->path ? 'page' : null], Icon::show($door[2]), Html::span($door[1]))), $doors)) : null) : null,
        Html::div(['class' => 'toolbars', 'data-is' => $sign((string) $rows)], $rows));
};
