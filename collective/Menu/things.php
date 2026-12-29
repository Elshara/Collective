<?php
namespace Collective;

/**
 * Returns what can be done with one kind of building block, always in the same order: make a new one; change those that there are; see all of them on one page. What
 * has been put into a menu is there already, and does not stand here once more.
 *
 *     Person::current(olivia());
 *     $title = fn ($one) => is_array($one) ? $one['title'] : $one;
 *     array_map($title, Menu::at('/')->things('reaction'))  →  ['New reaction', '-', 'All reactions']
 *     make('page', ['title' => 'Rules'], olivia()); make('page', ['title' => 'Not yet', 'state' => 'draft'], olivia());
 *     array_map($title, Menu::at('/')->things('page'))  →  ['New page', '-', 'Not yet', '-', 'All pages']
 *     make('page', ['title' => 'Hidden', 'menu' => 'none'], olivia());
 *     array_map($title, Menu::at('/')->things('page'))  →  ['New page', '-', 'Hidden', 'Not yet', '-', 'All pages']
 *
 * If two are called the same, each says where it stands.
 *
 *     $page = make('page', ['title' => 'Shop'], olivia());
 *     foreach (['post', 'menu'] as $kind) { make('action', ['title' => 'Buy', 'kinds' => [$kind], 'does' => 'open', 'opens' => 'elsewhere', 'to' => 'https://example.org/', 'menu' => 'none'], olivia()); }
 *     $all = array_map($title, Menu::at('/')->things('action'));
 *     [count($all), in_array('Buy (Posts)', $all, true), in_array('Buy (The menu at the top)', $all, true)]  →  [6, true, true]
 *     Person::current(ada());
 *     Menu::at('/')->things('page')  →  []
 */
return function (Menu $menu, string $name): array {
    [$person, $kind] = [$menu->person, Kind::building()[$name] ?? null];
    if (! $kind) { return []; }
    $menu->built('view'); // says what stands in a menu, and what in none
    $there = [...array_column(array_merge(...array_values(array_diff_key($menu->built, ['none' => 0]))), 'key'), 'idea:' . (Home::first($person)?->id ?? 0)];
    $some = Find::kind($name, ['states' => ['public', 'draft'], 'sort' => 'title', 'loose' => $name !== 'action'], $person)->ideas(60);
    $some = array_values(array_filter($some, static fn ($one) => $person->may('edit', $one) && ! in_array("idea:$one->id", $there, true)));
    $names = array_count_values(array_map(static fn ($one) => $one->headline(60), $some));
    $where = static fn (Idea $one): string => implode(', ', array_intersect_key(Button::places(), array_flip((array) $one->kinds))) ?: (string) Idea::get((int) $one->place)?->headline(40);
    $each = array_map(static function ($one) use ($menu, $names, $where) {
        $title = $one->headline(60);
        $look = ['title' => $names[$title] > 1 && ($at = $where($one)) !== '' ? "$title ($at)" : $title, 'icon' => (string) ($one->icon ?: $one->word()->icon)];
        // A toolbar shows here what it holds; a page that stands in no menu opens; everything else asks what is to change
        if ($one->kind === 'toolbar') { return $look + ['isLater' => true] + (array) $menu->entry("menu:own/change/$one->id"); }
        return $look + ($one->kind === 'page' ? ['address' => $one->url()] : ['address' => "/do/edit?about=$one->id", 'asks' => true]);
    }, $some);
    return $menu->tidy([
        $menu->entry("add:$name", ['title' => $kind->called('New'), 'icon' => 'plus']),
        $name === 'toolbar' && ! array_filter($some, static fn ($one) => $one->stands === 'bar' && $one->person === $person->id) ? $menu->entry('add:toolbar?stands=bar', ['title' => t('Put together the menu at the top'), 'icon' => 'app-window']) : null,
        '-', ...$each,
        '-', $name === 'role' ? 'page:manage_roles' : $menu->entry('at:/manage/built' . ($name === 'page' ? '' : "/$name"), ['title' => $kind->called('All'), 'icon' => 'list']),
    ]);
};
