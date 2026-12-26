<?php
namespace Collective;

/**
 * Tells whether a piece of HTML does something that a text cannot do: it has scripts, forms or areas to draw on. Such a
 * piece needs a frame of its own.
 *
 *     Markup::isLive('<p style="color:red">x</p><details><summary>y</summary></details>')  →  false
 *     [Markup::isLive('<canvas></canvas>'), Markup::isLive('<p onclick="x()">'), Markup::isLive('<input type="range">'), Markup::isLive('<input type="checkbox">')]  →  [true, true, true, false]
 */
return fn (string $html): bool => (bool) preg_match('/<(script|canvas|form|select|textarea|button|datalist|output|template|slot|dialog|object|applet|noscript)\b|<input\b(?![^>]*type=["\']?checkbox)|<[^>]*\s(on[a-z]+|popover|popovertarget|contenteditable|command)\b\s*=?/i', $html);
