<?php
namespace Collective;

/**
 * Returns on what a button can stand, besides pages: on the profile of everybody, on every space, on each idea of a format, and in the menu at the top.
 *
 *     array_slice(array_keys(Button::places()), 0, 3)  →  ['person', 'space', 'post']
 *     [Button::places()['person'], array_key_last(Button::places())]  →  ['People', 'menu']
 */
return function (): array {
    $kinds = array_filter(['person' => Kinds::get('person'), 'space' => Kinds::get('space')], static fn ($kind) => $kind->name === 'person' || Kind::isOn($kind)) + Kind::used();
    return array_map(static fn ($kind) => $kind->called('Section'), $kinds) + ['menu' => t('The menu at the top')];
};
