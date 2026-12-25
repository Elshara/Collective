<?php
namespace Collective;

/**
 * Makes HTML of a text without formatting: paragraphs, line breaks and links.
 *
 *     Text::paragraphs("See https://example.com/a?b=1&c=2.\nBye <3")  →  '<p>See <a href="https://example.com/a?b=1&amp;c=2" rel="nofollow ugc noopener">example.com/a?b=1&amp;c=2</a>.<br>Bye &lt;3</p>'
 *     Text::paragraphs('')  →  ''
 */
return function (string $text): string {
    $html = '';
    foreach (preg_split('/\n{2,}/', trim(str_replace("\r\n", "\n", $text))) as $part) {
        if ($part !== '') { $html .= '<p>' . str_replace("\n", '<br>', Text::links($part)) . '</p>'; }
    }
    return $html;
};
