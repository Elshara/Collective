<?php
namespace Collective;

/**
 * Everything that can be set about one format: its questions, how it is shown, who may do what, and the buttons on each of them.
 *
 *     Person::current(olivia());
 *     $one = Menu::at('/')->holds('format/one/event');
 *     [array_column($one, 'is', 'title')['What one of them is called'], array_column($one, 'branch')]  →  ['Event', ['format/questions/event', 'format/buttons/event']]
 *     Person::current(ada());
 *     Menu::at('/')->holds('format/one/event')  →  []
 */
return function (Menu $menu, string $name): array {
    $kind = Kinds::find($name);
    if (! $kind || ! $menu->person->may('shape') || ! isset(Kind::offered()[$name]) && $name !== 'person') { return []; }
    $values = Action::values(Actions::get('shape'), null, ['kind' => $name]);
    $rare = array_filter($values, static fn ($one) => ! empty($one['isRare']));
    return [
        ['title' => $name === 'person' ? t('What is asked about people') : t('What is asked'), 'icon' => 'text-cursor-input', 'branch' => "format/questions/$name"],
        ...array_values(array_diff_key($values, $rare)),
        ['title' => $name === 'person' ? t('Buttons on every profile') : t('Buttons on each of them'), 'icon' => 'mouse-pointer-click', 'branch' => "format/buttons/$name"],
        ['title' => t('More about it'), 'icon' => 'more', 'holds' => array_values($rare)],
        ['title' => t('All of it'), 'icon' => (string) $kind->icon, 'address' => "/do/shape?kind=$name", 'asks' => true],
    ];
};
