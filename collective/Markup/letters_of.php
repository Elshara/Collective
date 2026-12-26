<?php
namespace Collective;

/**
 * Returns the letters in parts of HTML exactly as they are, with every space and line break, as code needs it.
 *
 *     Markup::letters_of(Markup::tree("<code>if (a) {\n  <b>b</b>();\n}</code>"))  →  "if (a) {\n  b();\n}"
 */
return function (array $nodes): string {
    return implode('', array_map(static fn ($node) => is_string($node) ? $node : ($node->name === 'br' ? "\n" : Markup::letters_of($node->in)), $nodes));
};
