<?php
namespace Collective;

/**
 * What can be built by example: the examples below what they are good for, and in each of them its steps.
 *
 *     Kind::blank(); Person::current(olivia()); $menu = Menu::at('/');
 *     [$menu->holds('file/example')[0]['group'], $menu->holds('file/example')[0]['holds'][0]['title']]  →  ['To talk', 'Forum']
 *     $forum = $menu->holds('file/example/forum');
 *     [$forum[0]['title'], $forum[2]['title'], end($forum)['title']]  →  ['1. Format: Topic', '3. Page: Forum', 'What comes of it, and why']
 *     $menu->holds('file/example/nonsense')  →  []
 */
return function (Menu $menu, string $name = ''): array {
    if ($name === '') {
        $groups = Example::grouped($menu->person);
        return [...array_map(static fn ($group, $examples) => ['group' => $group, 'holds' => array_map(static fn ($one) => ['isLater' => true] + (array) $menu->entry("menu:file/example/$one"), array_keys($examples))], array_keys($groups), $groups),
            '-', $groups ? $menu->entry('page:examples', ['title' => t('All examples on one page'), 'icon' => 'list-tree']) : null];
    }
    $example = Example::find($name, $menu->person);
    if (! $example) { return []; }
    return [...array_map(static fn ($step) => "step:$name.$step", array_keys(Example::steps($example, $menu->person))),
        '-', Example::next($example, $menu->person) ? $menu->entry("do:build_example?example=$name", ['title' => t('Build all of it as suggested')]) : null,
        $menu->entry("at:/examples/$name", ['title' => t('What comes of it, and why'), 'icon' => 'info'])];
};
