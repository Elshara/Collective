<?php
namespace Collective;

/**
 * Those who write with the author so far.
 *
 *     $post = make('post'); Link::add(ben()->id, 'writes', $post->id);
 *     Actions::get('cowrite')->before([$post])  →  ['people' => [ben()->id]]
 */
return function (array $things): array {
    return ['people' => $things ? Link::sources($things[0]->id, 'writes') : []];
};
