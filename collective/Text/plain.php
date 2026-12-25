<?php
namespace Collective;

/**
 * Returns the text of a piece of HTML in one line.
 *
 *     Text::plain('<p>Fish &amp; <b>chips</b></p><p>Please</p>')  →  'Fish & chips Please'
 */
return function (string|\Stringable|null $html): string {
    return \Collective_Text::fromHtml((string) $html);
};
