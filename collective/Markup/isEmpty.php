<?php
namespace Collective;

/**
 * Says whether a formatted text shows nothing at all: no word, no picture, nothing that plays.
 *
 *     [Markup::isEmpty(''), Markup::isEmpty('<p><br></p> &nbsp;'), Markup::isEmpty('<p>A</p>'), Markup::isEmpty('<p><img src="/a.png"></p>')]  →  [true, true, false, false]
 */
return function (string $html): bool {
    return Text::plain($html) === '' && ! preg_match('/<(img|video|audio|iframe|hr|picture|math|svg|input|meter|progress)\b/i', $html);
};
