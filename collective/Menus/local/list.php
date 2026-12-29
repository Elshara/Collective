<?php
namespace Collective;

/**
 * How the list that is open is shown: as what, in which order, in which groups, how many at once, and only some of it; and what can be done with many of its ideas
 * at once. In a list that is always shown in the same way, nothing can be chosen.
 *
 *     make('photo', [], ben());
 *     Person::current(ada());
 *     $all = array_column(Menu::at('/photos')->holds('local/list'), 'title');
 *     [$all[0], in_array('Only some of them', $all, true), end($all)]  →  ['Shown as', true, 'Export this list']
 *     Menu::at('/me')->idea  →  null
 */
return function (Menu $menu): array {
    $list = $menu->list && $menu->list->path[0] === '/' && ($menu->list->facts['bar'] ?? true) ? $menu->list : null;
    $values = $list ? Action::values(Actions::get('set_view'), null, ['of' => $list->address(['page' => null])]) : [];
    return [
        ...array_values(array_intersect_key($values, ['display' => 1, 'sort' => 1, 'group' => 1, 'size' => 1, 'turn' => 1])), 'do:only',
        $list && $menu->person->id ? $menu->entry('do:set_view', ['title' => t('More about this list'), 'icon' => 'more']) : null,
        '-', 'do:several', $list && $menu->person->id ? $menu->entry('at:/export?of={list}', ['title' => t('Export this list')]) : null,
    ];
};
