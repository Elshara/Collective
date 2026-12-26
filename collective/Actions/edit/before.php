<?php
namespace Collective;

/**
 * What the form contains in the beginning.
 *
 *     Actions::get('edit')->before([make('post', ['title' => 'Roses'])])['title']  →  'Roses'
 */
return function (array $ideas): array {
    return $ideas ? $ideas[0]->values() : [];
};
