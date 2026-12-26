<?php
namespace Collective;

/**
 * Returns the plain text of an element that Markup::tree() has made.
 *
 *     Markup::says(Markup::tree('<p>A <b>red</b> rose</p>')[0])  →  'A red rose'
 *     Markup::says(null)  →  ''
 */
return fn (?object $node): string => $node === null ? '' : implode('', array_map(static fn ($one) => is_string($one) ? $one : ($one->name === 'br' ? "\n" : Markup::says($one)), $node->in));
