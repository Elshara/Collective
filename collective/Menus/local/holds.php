<?php
namespace Collective;

/**
 * The local menu: what can be done with the one thing that somebody is on, in groups; without one, with the page that is open. It opens with the key for menus, and stands
 * among the menus at the top as well. Above it stand the shortcuts of whoever is here, and those that have been put together for everybody. What stands there does
 * not stand below once more, or everything else is behind "Everything else", as they like it.
 *
 *     $post = make('post', ['title' => 'Tea'], ada());
 *     $title = fn ($one) => is_array($one) ? $one['title'] : $one;
 *     Person::current(ben());
 *     array_map($title, Menu::at('/')->with($post)->holds('local'))  →  ['Go to it', 'Actions', 'Share', 'Organise', 'Safety', 'Information']
 *     Person::current(ada());
 *     array_map($title, Menu::at($post->url())->holds('local'))  →  ['Edit', 'Actions', 'Share', 'Organise', 'Information']
 *     array_map($title, Menu::at('/photos')->holds('local'))  →  ['Share', 'Organise', 'This list', 'Information']
 *     $own = make('toolbar', ['title' => 'Quick', 'stands' => 'local', 'entries' => [['what' => 'deed:pin'], ['what' => 'deed:collect'], ['what' => 'deed:join']]], ada());
 *     array_map($title, Menu::at($post->url())->holds('local'))  →  ['Pin', 'Add to …', '-', 'Edit', 'Actions', 'Share', 'Organise', 'Information']
 *     in_array('Pin', array_map($title, array_column(Menu::at($post->url())->holds('local'), 'holds', 'title')['Organise']), true)  →  false
 *     $own->below = 'more'; $own->save();
 *     array_map($title, Menu::at($post->url())->holds('local'))  →  ['Pin', 'Add to …', '-', 'Everything else']
 */
return function (Menu $menu): array {
    if (! $menu->isLocal()) { return []; }
    $own = Toolbar::at($menu, 'local');
    $shortcuts = $menu->tidy(array_merge(...array_map(static fn ($one) => ['-', ...Toolbar::entries($one, $menu)], $own)));
    if (! $shortcuts) { return $menu->groups('local'); }
    if ($own[0]->below === 'more') { return [...$shortcuts, '-', 'menu:local/more']; }
    return [...$shortcuts, '-', ...$menu->without($menu->groups('local'), array_map($menu->key(...), array_filter($shortcuts, 'is_array')))];
};
