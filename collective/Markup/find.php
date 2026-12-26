<?php
namespace Collective;

/**
 * Finds the first element with one of the names in what Markup::tree() has made, or null.
 *
 *     Markup::find(Markup::tree('<figure><img src="/a.png"></figure>'), 'img')->has['src']  →  '/a.png'
 *     Markup::find(Markup::tree('<p>x</p>'), 'img', 'video')  →  null
 */
return function (array $nodes, string ...$names): ?object {
    foreach ($nodes as $node) {
        if (is_string($node)) { continue; }
        if (in_array($node->name, $names, true)) { return $node; }
        if ($found = Markup::find($node->in, ...$names)) { return $found; }
    }
    return null;
};
