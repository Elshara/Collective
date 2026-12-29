<?php
namespace Collective;

/**
 * Where one can go, what else belongs to the page that is open, and how its list is shown. What is chosen now is marked.
 *
 *     Person::current(ada());
 *     $view = Menu::at('/photos?sort=best')->holds('view');
 *     $list = array_column(array_column($view, 'holds', 'group')['How this list is shown'], 'is', 'title');
 *     $list['Order']  →  'Best'
 *     Person::current(Person::guest());
 *     make('photo', ['title' => 'Roses'], ada());
 *     array_column(Menu::at('/photos')->holds('view'), 'title')  →  ['First page', 'Go to']
 */
return function (Menu $menu): array {
    $page = $menu->made();
    $view = $menu->list && $menu->list->path[0] === '/' && ($menu->list->facts['bar'] ?? true) ? $menu->list : null;
    $of = $view ? rawurlencode($view->address(['page' => null])) : '';
    $values = $view ? Action::values(Actions::get('set_view'), null, ['of' => $view->address(['page' => null])]) : [];
    $isMember = $menu->person->id > 0;
    return [
        $menu->entry('page:home', ['title' => t('First page'), 'icon' => 'home', 'says' => (string) Setting::get('name')]),
        $isMember ? $menu->entry("idea:{$menu->person->id}", ['title' => t('My page'), 'icon' => 'user', 'says' => t('what I have made')]) : null,
        ['title' => t('Go to'), 'icon' => 'compass', 'branch' => 'view/places'],
        '-', ['group' => t('This page'), 'holds' => Menu::views($page)],
        ['group' => t('How this list is shown'), 'holds' => [
            ...array_values(array_intersect_key($values, ['display' => 1, 'sort' => 1, 'group' => 1, 'size' => 1, 'turn' => 1])),
            $view && ($view->fields() || ($view->facts['words'] ?? '') !== false) ? ['title' => t('Only some of them'), 'icon' => 'filter', 'address' => "/do/only?of=$of", 'asks' => true] : null,
            $view && $isMember ? ['title' => t('More about this list'), 'icon' => 'more', 'says' => t('begin with it, give it a name of its own, show it like this to everybody'), 'address' => "/do/set_view?of=$of", 'asks' => true] : null,
        ]],
        '-', ...$isMember ? array_values(Action::values(Actions::get('shape_me'), null, [], ['tone', 'scale', 'language'])) : [],
        $isMember ? 'run:full' : null, 'page:me?tab=views',
    ];
};
