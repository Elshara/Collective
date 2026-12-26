<?php
namespace Collective;

/**
 * Where to?
 *
 *     Action::fields(Actions::get('move'), [make('photo')])['place']->of  →  'photo'
 */
return function (array $ideas, array $values): array {
    return Field::list(['place' => ['type' => 'place', 'title' => 'Where to?', 'of' => $ideas ? $ideas[0]->kind : null, 'help' => 'Choose from the list, or enter the address of a space, an album, a folder or any other idea', 'grows' => true]]);
};
