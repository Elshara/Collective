<?php
namespace Collective;

/**
 * What somebody has said about oneself so far, besides what stands in the sentences.
 *
 *     Person::current(ada());
 *     [isset(Actions::get('shape_me')->before([])['title']), array_key_exists('birthday', Actions::get('shape_me')->before([]))]  →  [false, true]
 */
return function (array $ideas): array {
    return array_diff_key(array_intersect_key(Person::current()->values(), Field::asked('person')), ['title' => 0, 'city' => 0, 'tags' => 0, 'language' => 0, 'audience' => 0]);
};
