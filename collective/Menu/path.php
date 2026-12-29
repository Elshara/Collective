<?php
namespace Collective;

/**
 * Returns the entries that lead to a function in the menus, from the title of the menu down to the function itself. Each stands in one place only. Only the menus that are
 * needed are looked at.
 *
 *     Person::current(olivia());
 *     array_map(fn ($one) => [$one['title'], $one['branch'] ?? ''], Menu::at('/')->path('add:event'))  →  [['File', 'file'], ['New', 'file/new'], ['Event', '']]
 *     Menu::at('/')->path('page:nonsense')  →  []
 *     array_column(Menu::at('/')->path('page:manage_system'), 'title')  →  ['Settings', 'The server', 'System']
 *     [array_column(Menu::at('/')->path('menu:file'), 'title'), array_column(Menu::at('/')->path('menu:file/new'), 'title')]  →  [['File'], ['File', 'New']]
 *     Person::current(Person::guest());
 *     Menu::at('/photos')->path('at:/details?of=%2Fphotos')  →  []
 *     Person::current(olivia());
 *
 * With several names, it is the way to the first of them that stands in a menu.
 *
 *     array_column(Menu::at('/')->path(['add:event?place=5', 'add:event', 'page:search']), 'title')  →  ['File', 'New', 'Event']
 *
 * What is fetched only when somebody opens it, such as all that can be set about one format, is looked at if the name speaks of that.
 *
 *     array_slice(array_column(Menu::at('/')->path('do:shape?kind=photo'), 'title'), 0, 3)  →  ['Build', 'Formats', 'Photos']
 */
return function (Menu $menu, array|string $what): array {
    $wanted = array_flip(array_values((array) $what));
    $name = (string) array_key_first($wanted);
    // A page says itself where it stands
    $word = count($wanted) !== 1 ? null : (preg_match('/^page:([a-z_]+)$/D', $name, $found) ? Pages::find($found[1]) : (preg_match('~^at:/([a-z]+)\?~', $name, $found) ? Page::find("/$found[1]")?->word : null));
    if (($at = (string) $word?->menu) !== '' && ($name[0] === 'p' || str_starts_with($at, 'local/'))) {
        $way = isset($menu->titles()[strtok($at, '/')]) ? array_filter([$menu->entry('menu:' . strtok($at, '/')), $menu->entry("menu:$at"), $menu->entry($name)]) : [];
        return count($way) === 3 ? $way : [];
    }
    // So does a menu of the first level, and one right below it
    if (count($wanted) === 1 && preg_match('~^menu:([a-z]+)(/[a-z]+)?$~D', $name, $found) && isset($menu->titles()[$found[1]])) {
        $first = $menu->entry("menu:$found[1]");
        if (! isset($found[2])) { return [$first]; }
        if (in_array($name, $menu->listed($found[1]), true) && ($entry = $menu->entry($name))) { return [$first, $entry]; }
    }
    [$later, $best, $way] = [[], count($wanted), []];
    $look = static function (array $entries, array $before) use (&$look, &$later, &$best, &$way, $menu, $wanted): void {
        foreach ($entries as $entry) {
            // A short name says already whether it is the one: only what is meant, or holds something, is made
            if (is_string($entry)) { $entry = isset($wanted[$entry]) || str_starts_with($entry, 'menu:') || str_starts_with($entry, 'idea:') ? $menu->entry($entry) : null; }
            if (! $entry) { continue; }
            $key = $menu->key($entry);
            $here = [...$before, ['key' => $key] + $entry];
            if (($wanted[$key] ?? $best) < $best) { [$best, $way] = [$wanted[$key], $here]; }
            if ($best > 0 && isset($entry['branch']) && ! empty($entry['isLater'])) { $later[$entry['branch']] ??= $here; continue; }
            if ($best > 0 && (isset($entry['holds']) || isset($entry['branch']))) { $look($entry['holds'] ?? $menu->listed($entry['branch']), $here); }
            if ($best === 0) { return; }
        }
    };
    // What is done with a thing stands in the local menu; there it is found soonest
    $names = array_keys($menu->titles());
    if (preg_match('/^(deed|insert|at|run|menu:local)/', $name)) { $names = array_unique(['local', ...$names]); }
    foreach ($names as $one) { if ($best > 0) { $look(["menu:$one"], []); } }
    foreach ($later as $branch => $before) {
        $about = preg_quote(basename($branch), '~');
        if ($best > 0 && array_filter(array_keys($wanted), static fn ($one) => (bool) preg_match("~[=/:]$about(?![\\w-])~", (string) $one))) { $look($menu->listed($branch), $before); }
    }
    return $way;
};
