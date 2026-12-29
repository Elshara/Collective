<?php
namespace Collective;

/**
 * Does something with what is open: "deed:pin". With a step, it asks for one value of it: "deed:edit?step=title".
 *
 *     Person::current(ada());
 *     $menu = Menu::at(make('post', ['title' => 'Tea'], ada())->url());
 *     [Entry::deed($menu, 'pin')['title'], Entry::deed($menu, 'edit', ['step' => 'title'])['is'], Entry::deed($menu, 'join'), Entry::deed(Menu::at('/posts'), 'pin')]  →  ['Pin', 'Tea', null, null]
 *
 * It can also be meant for one idea, whatever is open: "deed:edit?about=12".
 *
 *     $post = make('post', ['title' => 'Coffee'], ada());
 *     [Entry::deed(Menu::at('/'), 'edit', ['about' => $post->id])['address'] === "/do/edit?about=$post->id", Entry::deed(Menu::at('/'), 'edit', ['about' => make('post', ['audience' => 'me'], ben())->id])]  →  [true, null]
 */
return function (Menu $menu, string $name, array $given = []): ?array {
    $isMeant = isset($given['about']);
    $idea = $isMeant ? Idea::get((int) $given['about']) : $menu->part ?? $menu->idea;
    unset($given['about']);
    $action = Action::known($name, $menu->person);
    if (! $isMeant) { $given += array_filter(['in' => $menu->in]); }
    if (! $idea || ! $action || $isMeant && ! $menu->person->sees($idea) || in_array($action->on, ['kind', 'nothing'], true) || ! Action::fits($action, $idea, $menu->person, $given) && ! Action::begins($action, $idea, $menu->person)) { return null; }
    if ($action->keeps && ! isset($given['step']) && $one = Action::oneAnswer($action, $idea, array_diff_key($given, ['in' => 0]))) { return $one; }
    if ($name === 'edit' && isset($given['step'])) { return Action::values($action, $idea, [], [(string) $given['step']])[$given['step']] ?? null; }
    return Action::entry($action, $idea, array_diff_key($given, in_array('in', (array) $action->takes, true) ? [] : ['in' => 0]));
};
