<?php
namespace Collective;

/**
 * Returns the text from which a formula was made, or null if it is not known.
 *
 *     Markup::maths_of(Markup::tree(Markup::maths('x^2'))[0])  →  'x^2'
 *     Markup::maths_of(Markup::tree('<math><mi>x</mi></math>')[0])  →  null
 */
return function (object $node): ?string {
    foreach ($node->in as $one) {
        if (is_string($one)) { continue; }
        if ($one->name === 'annotation' && ($one->has['encoding'] ?? '') === 'application/x-tex') { return is_string($one->in[0] ?? null) ? $one->in[0] : null; }
        if (($source = Markup::maths_of($one)) !== null) { return $source; }
    }
    return null;
};
