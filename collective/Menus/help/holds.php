<?php
namespace Collective;

/**
 * How to find what one is looking for: a function by its words, the keys, everything on one page, and what is new.
 *
 *     Person::current(ada());
 *     array_column(array_filter(Menu::at('/')->holds('help'), 'is_array'), 'title')  →  ['Find a function', 'All menus on one page', 'Keys', 'Conversation', 'Examples', 'Overview', 'For programs']
 */
return function (Menu $menu): array {
    return ['run:find', $menu->entry('page:menu', ['title' => t('All menus on one page'), 'icon' => 'list-tree']), 'run:keys', '-', ...$menu->pages('help')];
};
