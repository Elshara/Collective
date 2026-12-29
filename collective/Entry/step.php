<?php
namespace Collective;

/**
 * Leads to a step of an example: "step:forum.topic". What is done already leads to what has been made, and what has to wait says for what.
 *
 *     Kind::blank(); Person::current(olivia()); $menu = Menu::at('/');
 *     [Entry::step($menu, 'forum.topic')['address'], Entry::step($menu, 'forum.topic')['title']]  →  ['/do/shape?example=forum.topic', '1. Format: Topic']
 *     [Entry::step($menu, 'about.link')['isOff'], Entry::step($menu, 'about.link')['says']]  →  [true, 'after step 1']
 *     [Entry::step($menu, 'forum.nonsense'), Entry::step($menu, 'nonsense')]  →  [null, null]
 *     Person::current(ada());
 *     Entry::step(Menu::at('/'), 'forum.topic')  →  null
 */
return function (Menu $menu, string $code): ?array {
    $example = Example::find((string) strtok($code, '.'), $menu->person);
    $steps = $example ? Example::steps($example, $menu->person) : [];
    $step = $steps[substr($code, strpos($code . '.', '.') + 1)] ?? null;
    if (! $step) { return null; }
    $entry = ['title' => "$step[n]. $step[title]", 'icon' => $step['icon']];
    if ($step['state'] === 'waits') { return $entry + ['says' => Example::waits($step, $steps), 'isOff' => true]; }
    $made = $step['state'] === 'done' && is_int($step['made']) ? Idea::get($step['made']) : null;
    if ($step['state'] === 'done') { return ['icon' => 'circle-check', 'says' => t('done')] + $entry + ['address' => $made ? $made->landing() : "/examples/$example->name"]; }
    return $entry + ['says' => $step['why'], 'address' => $step['address'], 'asks' => true];
};
