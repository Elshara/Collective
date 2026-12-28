<?php
namespace Collective;

/**
 * Returns on what a button can stand, besides pages: on the profile of everybody, on every space, on each idea of a format.
 *
 *     array_slice(array_keys(Button::places()), 0, 3)  →  ['person', 'space', 'post']
 *     Button::places()['person']  →  'People'
 */
return function (): array {
    $kinds = array_filter(['person' => Kinds::get('person'), 'space' => Kinds::get('space')], static fn ($kind) => $kind->name === 'person' || Kind::isOn($kind)) + Kind::used();
    return array_map(static fn ($kind) => $kind->called('Section'), $kinds);
};
