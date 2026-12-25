<?php
namespace Collective;

/**
 * Returns the beginning of a text, up to a whole word. HTML becomes plain text first.
 *
 *     Text::excerpt('<p>One two three four</p>', 9)  →  'One two…'
 *     Text::excerpt('One two', 9)  →  'One two'
 */
return function (string|\Stringable|null $html, int $length = 200): string {
    return \Collective_Text::excerpt(Text::plain($html), $length);
};
