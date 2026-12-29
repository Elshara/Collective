<?php
namespace Collective;

/**
 * The pages on which many people and spaces can be looked after at once, and where to decide about what waits. How much that is stands behind the name.
 *
 *     make('post', ['state' => 'waiting'], ada());
 *     Person::current(olivia());
 *     $all = Menu::at('/')->holds('people/manage');
 *     [array_column($all, 'title'), array_values(array_filter(array_column($all, 'counts')))]  →  [['Members', 'Spaces', 'Reports and approvals', 'Permissions'], [['manage_reports', 1]]]
 */
return fn (Menu $menu): array => $menu->pages('people/manage');
