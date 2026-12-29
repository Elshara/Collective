<?php
namespace Collective;

/**
 * Does something with what is open: "deed:pin". With a step, it asks for one value of it: "deed:edit?step=title".
 *
 *     Person::current(ada());
 *     $menu = Menu::at(make('post', ['title' => 'Tea'], ada())->url());
 *     [Entry::deed($menu, 'pin')['title'], Entry::deed($menu, 'edit', ['step' => 'title'])['is'], Entry::deed($menu, 'join'), Entry::deed(Menu::at('/posts'), 'pin')]  →  ['Pin', 'Tea', null, null]
 */
return function (Menu $menu, string $name, array $given = []): ?array {
    $idea = $menu->part ?? $menu->idea;
    $action = Action::known($name, $menu->person);
    $given += array_filter(['in' => $menu->in]);
    if (! $idea || ! $action || in_array($action->on, ['kind', 'nothing'], true) || ! Action::fits($action, $idea, $menu->person, $given)) { return null; }
    if ($name === 'edit' && isset($given['step'])) { return Action::values($action, $idea, [], [(string) $given['step']])[$given['step']] ?? null; }
    return Action::entry($action, $idea, array_diff_key($given, in_array('in', (array) $action->takes, true) ? [] : ['in' => 0]));
};
