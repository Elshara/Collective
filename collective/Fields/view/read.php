<?php
namespace Collective;

/**
 * Takes a list by its address, the way it is shown there, or as it has been kept.
 *
 *     $field = new Field('view', ['type' => 'view']);
 *     $field->read('/photos?sort=best')  →  ['kinds' => ['photo'], 'sort' => 'best', 'display' => 'gallery', 'size' => 24]
 *     $field->read('{"kinds":["photo"],"sort":"newest"}')  →  ['kinds' => ['photo'], 'sort' => 'newest']
 *     $field->read('/settings')  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): ?array {
    if (! is_string($sent) || ! str_starts_with($sent, '/')) { return Fields::get('structure')->part('read')($field, $sent, $before); }
    $view = View::at($sent) ?? throw new Problem(t('This is not a list.'), $field->name);
    return array_filter(array_intersect_key($view->find->view, array_flip(['kinds', 'where', 'place', 'person', 'words', 'sort', 'turn', 'display', 'group', 'size'])), static fn ($one) => ! in_array($one, [null, '', [], false], true));
};
