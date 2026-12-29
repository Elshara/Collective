<?php
namespace Collective;

/**
 * Returns the things for which a toolbar can be: pages and lists, people and spaces, and every idea of a format.
 *
 *     [array_slice(array_keys(Toolbar::things()), 0, 4), isset(Toolbar::things()['menu'])]  →  [['page', 'view', 'person', 'space'], false]
 *     [Toolbar::things()['view'], Toolbar::things()['photo']]  →  ['Lists', 'Photos']
 */
return function (): array {
    return array_map(static fn ($kind) => $kind->called('Section'), ['page' => Kinds::get('page'), 'view' => Kinds::get('view')]) + array_diff_key(Button::places(), ['menu' => 0]);
};
