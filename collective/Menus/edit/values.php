<?php
namespace Collective;

/**
 * Every value of what is open, with how it is now: what is rarely needed is folded.
 *
 *     Person::current(ada());
 *     $values = Menu::at(make('post', ['title' => 'Tea', 'tags' => ['green']], ada())->url())->holds('edit/values');
 *     [array_column($values, 'is', 'title')['Tags'], end($values)['title']]  →  ['green', 'All of it']
 */
return function (Menu $menu): array {
    $idea = $menu->part ?? $menu->idea;
    if (! $idea || ! Action::fits(Actions::get('edit'), $idea, $menu->person)) { return []; }
    $values = Action::values(Actions::get('edit'), $idea);
    $rare = array_filter($values, static fn ($one) => ! empty($one['isRare']));
    return [...array_values(array_diff_key($values, $rare)), ['title' => t('More about it'), 'icon' => 'more', 'holds' => array_values($rare)], $menu->entry('deed:edit', ['title' => t('All of it')])];
};
