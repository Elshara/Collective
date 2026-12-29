<?php
namespace Collective;

/**
 * The steps of one example, in their order, and all of it at once.
 *
 *     Kind::blank(); Person::current(olivia()); $menu = Menu::at('/');
 *     $forum = $menu->holds('build/example/forum');
 *     [$forum[0]['title'], $forum[2]['title'], end($forum)['title']]  →  ['1. Format: Topic', '3. Page: Forum', 'What comes of it, and why']
 *     $menu->holds('build/example/nonsense')  →  []
 */
return function (Menu $menu, string $name): array {
    $example = Example::find($name, $menu->person);
    if (! $example) { return []; }
    return [...array_map(static fn ($step) => "step:$name.$step", array_keys(Example::steps($example, $menu->person))),
        '-', Example::next($example, $menu->person) ? $menu->entry("do:build_example?example=$name", ['title' => t('Build all of it as suggested')]) : null,
        $menu->entry("at:/examples/$name", ['title' => t('What comes of it, and why'), 'icon' => 'info'])];
};
