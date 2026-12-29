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
 *     [Entry::do(Menu::at('/'), 'shape_network'), Entry::do(Menu::at('/'), 'shape_me', ['tone' => 'dark'])['title']]  →  [null, 'Light or dark: Dark']
 *
 * What is about a list goes by the one that is open, and what is taken back is what the person has done last:
 *
 *     $post = make('post', [], ada()); Action::run('pin', $post, [], ada());
 *     [Entry::do(Menu::at('/photos'), 'only')['address'], Entry::do(Menu::at($post->url()), 'only'), Entry::do(Menu::at('/'), 'undo', ['step' => 'last'])['title']]  →  ['/do/only?of=%2Fphotos', null, 'Undo']
 */
return function (Menu $menu, string $name, array $given = []): ?array {
    $action = Actions::find($name);
    if (! $action || $action->on !== 'nothing' || ! $menu->person->may($name)) { return null; }
    if ($name === 'undo' && ($given['step'] ?? '') === 'last') { return $menu->undo(); }
    if (in_array('of', (array) $action->takes, true) && ! isset($given['of'])) {
        $list = $menu->list;
        $has = $list && $list->path[0] === '/' ? $list->facts : null;
        $fits = match ($name) { 'several' => ! empty($has['bulk']), 'only' => $has && ($has['bar'] ?? true) && ($list->fields() || ($has['words'] ?? '') !== false), default => $has && ($has['bar'] ?? true) };
        if (! $fits) { return null; }
        $given = ['of' => $list->address(['page' => null])] + $given;
    }
    $isKept = $action->keeps || $action->can('keeps');
    if ($isKept && ! isset($given['step']) && $one = Action::oneAnswer($action, null, $given)) { return $one; }
    if ($isKept && isset($given['step'])) { return Action::values($action, null, array_diff_key($given, ['step' => 0, '_alone' => 0]), [(string) $given['step']])[$given['step']] ?? null; }
    return Action::entry($action, null, $given);
};
