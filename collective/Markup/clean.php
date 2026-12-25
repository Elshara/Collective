<?php
namespace Collective;

/**
 * Removes everything from HTML that could do harm, and keeps everything else.
 *
 *     Markup::clean('<b onclick="x()">Hello</b><script>x()</script>')  →  '<b>Hello</b>'
 */
return function (string|\Stringable|null $html): string {
    return \Collective_Html::clean((string) $html, in_array('moderator', Person::current()->rank(), true));
};
