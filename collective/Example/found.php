<?php
namespace Collective;

/**
 * Says where the function that a step uses stands in the menus: so whoever has followed an example finds it without one.
 *
 *     Kind::blank(); Person::current(olivia()); $menu = Menu::at('/');
 *     $steps = Example::steps(Examples::get('forum'));
 *     [Example::found($steps['topic'], $menu), Example::found($steps['page'], $menu)]  →  ['Build › Formats › New format', 'Build › Pages › New page']
 *     Example::found($steps['about'], $menu)  →  'Build › Formats › the format › What is asked'
 */
return function (array $step, Menu $menu): string {
    $kind = (string) ($step['also']['kind'] ?? '');
    $local = $menu->titles(true)['local']; // what is there as soon as the page is open
    $way = match ($step['do']) {
        'shape' => $menu->way('do:shape'),
        // What can only stand on a page is put into it there
        'publish' => $menu->way('add:' . ($kind ?: 'post')) ?: [$local, $menu->called('local/insert'), Kinds::get($kind ?: 'post')->called('One')],
        // Before the format is there, its name stands for it
        'shape_question' => [$menu->called('build'), $menu->called('build/formats'), $menu->called("build/format/$kind") ?: t('the format'), $menu->called("build/questions/$kind")],
        'put_in' => [$menu->called('build'), $menu->called('build/things/toolbar')],
        'start_with' => [$local, $menu->called('local/organise'), Actions::get('start_with')->called('Do')],
        'set_look' => $menu->way('page:manage_look'),
        'switch_kind' => $menu->way('page:manage_kinds'),
        default => $menu->way("do:$step[do]"),
    };
    return implode(' › ', $way);
};
