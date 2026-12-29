<?php
namespace Collective;

/**
 * Everything that can be set about one format: its questions, what it is called, how it is shown, who may do what.
 *
 *     Person::current(olivia());
 *     $one = Menu::at('/')->holds('build/format/event');
 *     [array_column($one, 'is', 'title')['What one of them is called'], array_column($one, 'branch')]  →  ['Event', ['build/questions/event']]
 *     Person::current(ada());
 *     Menu::at('/')->holds('build/format/event')  →  []
 */
return function (Menu $menu, string $name): array {
    $kind = Kinds::find($name);
    if (! $kind || ! $menu->person->may('shape') || ! isset(Kind::offered()[$name]) && $name !== 'person') { return []; }
    $values = Action::values(Actions::get('shape'), null, ['kind' => $name]);
    $rare = array_filter($values, static fn ($one) => ! empty($one['isRare']));
    return [
        ['title' => t('Step by step'), 'icon' => 'list-ordered', 'address' => "/do/shape?kind=$name", 'asks' => true],
        "menu:build/questions/$name", '-',
        ...array_values(array_diff_key($values, $rare)),
        ['title' => t('Rarely needed'), 'icon' => 'more', 'holds' => array_values($rare)],
    ];
};
