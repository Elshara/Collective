<?php
namespace Collective;

/**
 * The elements of HTML that a text may contain: each file in Elements/ describes one of them, with an example that is used
 * for the tests, for the help page and by the editor. Facts:
 *
 * - `has`: attributes, besides those that every element may have (see `everywhere` in any.php)
 * - `isBlock`: ends a paragraph; `isEmpty`: has no contents; `isRaw`: its contents are text, not HTML
 * - `within`: is only allowed inside one of these; `needs`: is left out without this attribute
 * - `ends`: which open elements it ends, and up to which one around them
 * - `becomes` (and `class`): today's element for an old one
 * - `keeps`: 'contents' leaves out the element, but not what is in it; 'nothing' leaves out both
 * - `parts`, `words`: elements inside a drawing or formula, and those among them that contain text
 * - `markdown`, `bbcode`: how it is written there, {} stands for the contents
 */
final class Elements extends Words {}
