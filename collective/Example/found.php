<?php
namespace Collective;

/**
 * Says where the function that a step uses stands in the menus: so whoever has followed an example finds it without one.
 *
 *     Kind::blank(); Person::current(olivia()); $menu = Menu::at('/');
 *     $steps = Example::steps(Examples::get('forum'));
 *     [Example::found($steps['topic'], $menu), Example::found($steps['page'], $menu)]  →  ['File › New › To build with › Format', 'File › New › To build with › Page']
 *     Example::found($steps['about'], $menu)  →  'Format › the format › What is asked'
 */
return function (array $step, Menu $menu): string {
    $kind = (string) ($step['also']['kind'] ?? '');
    $way = match ($step['do']) {
        'shape' => $menu->way('do:shape'),
        'publish' => $menu->way('add:' . ($kind === '' ? 'post' : $kind)),
        // Before the format is there, its name stands for it
        'shape_question' => [$menu->called('format'), Kinds::find($kind)?->called('Section') ?? t('the format'), t('What is asked')],
        'put_in' => [$menu->called('view'), t('Toolbars')],
        'start_with' => [$menu->called('edit'), t('Show it first')], // as soon as the page is open
        'set_look' => $menu->way('page:manage_look'),
        'switch_kind' => $menu->way('page:manage_kinds'),
        default => $menu->way("do:$step[do]"),
    };
    return implode(' › ', $way);
};
