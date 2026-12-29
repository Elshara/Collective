<?php
namespace Collective;

/**
 * Does something that is not about one idea: "do:invite_friends". With a step, it asks only that one question, and says how it is now: "do:shape_network?step=name".
 *
 *     Person::current(olivia());
 *     $menu = Menu::at('/');
 *     [Entry::do($menu, 'invite_friends')['address'], Entry::do($menu, 'shape_network', ['step' => 'name'])['is']]  →  ['/do/invite_friends', (string) Setting::get('name')]
 *     Entry::do($menu, 'pin')  →  null
 *     Person::current(ada());
 *     Entry::do(Menu::at('/'), 'shape_network')  →  null
 */
return function (Menu $menu, string $name, array $given = []): ?array {
    $action = Actions::find($name);
    if (! $action || $action->on !== 'nothing' || ! $menu->person->may($name)) { return null; }
    if (isset($given['step']) && ($action->keeps || $action->can('keeps'))) { return Action::values($action, null, array_diff_key($given, ['step' => 0, '_alone' => 0]), [(string) $given['step']])[$given['step']] ?? null; }
    return Action::entry($action, null, $given);
};
