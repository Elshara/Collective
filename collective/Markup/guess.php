<?php
namespace Collective;

/**
 * Finds out how a text is formatted.
 *
 *     [Markup::guess('<p>Hello</p>'), Markup::guess('Hello **you**'), Markup::guess('[b]Hello[/b]'), Markup::guess('Hello you')]  →  ['html', 'markdown', 'bbcode', 'plain']
 *     Markup::guess("# Title\n\n- one\n- two")  →  'markdown'
 *     Markup::guess('2 < 3 and 4 > 3')  →  'plain'
 */
return function (string $text): string {
    if (preg_match('/\[(b|i|u|s|url|img|quote|code|list|size|color|center|youtube|spoiler)(=[^\]]*)?\].*?\[\/\1\]/is', $text)) { return 'bbcode'; }
    if (preg_match('/<(p|div|br|b|i|u|strong|em|a|img|h[1-6]|ul|ol|li|table|blockquote|pre|code|span|hr|figure|iframe|video|audio|details)\b[^<>]*>/i', $text)) { return 'html'; }
    if (preg_match('/\*\*\S.*?\S?\*\*|__\S.*?__|^#{1,6} \S|^\s*([-*+]|\d+\.) \S|^> |`[^`\n]+`|^```|!?\[[^\]\n]*\]\([^)\s]+|~~\S.*?~~|^\|.+\|\s*$/m', $text)) { return 'markdown'; }
    return 'plain';
};
