<?php
namespace Collective;

/**
 * Returns what can be done with the idea that is open: what belongs to some groups of actions, such as "manage" or "react".
 *
 *     Person::current(ada());
 *     $menu = Menu::at(make('post', ['title' => 'Tea'], ada())->url());
 *     $titles = array_column($menu->deeds(['manage']), 'title');
 *     [in_array('Pin', $titles), in_array('Delete', $titles), in_array('Follow', $titles), array_column($menu->deeds(['manage'], ['pin']), 'title') === array_values(array_diff($titles, ['Pin']))]  →  [true, true, false, true]
 */
return function (Menu $menu, array $groups, array $without = []): array {
    $idea = $menu->part ?? $menu->idea;
    if (! $idea) { return []; }
    $offers = array_filter(Action::offers($idea, $menu->person, null, array_filter(['in' => $menu->in])), static fn ($action) => in_array($action->group, $groups, true) && ! in_array($action->name, $without, true) && ! preg_match('/^n\d+$/D', $action->name)); // own buttons: see buttons()
    $order = array_flip($groups);
    uasort($offers, static fn ($a, $b) => [$order[$a->group], $a->order, $a->name] <=> [$order[$b->group], $b->order, $b->name]);
    return array_values(array_map(static fn ($action) => $menu->entry("deed:$action->name"), $offers));
};
