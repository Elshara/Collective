<?php
namespace Collective;

/**
 * Those who write with the author so far.
 *
 *     $post = make('post'); Link::add(ben()->id, 'writes', $post->id);
 *     Actions::get('cowrite')->before([$post])  →  ['people' => [ben()->id]]
 */
return function (array $ideas): array {
    return ['people' => $ideas ? Link::sources($ideas[0]->id, 'writes') : []];
};
