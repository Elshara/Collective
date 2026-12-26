<?php
namespace Collective;

/**
 * Makes HTML of a text in Markdown, BBCode or without formatting. The result still has to be cleaned.
 *
 *     Markup::html('<b>x</b> :rose:', 'html')  →  '<b>x</b> 🌹'
 *     Markup::html('a < b', 'plain')  →  '<p>a &lt; b</p>'
 *     Markup::html('**x**', 'markdown')  →  '<p><strong>x</strong></p>'
 *     Markup::html('[b]x[/b] :rose:', 'bbcode')  →  '<p><strong>x</strong> 🌹</p>'
 */
return function (string $text, string $format): string {
    return match ($format) {
        'markdown' => Markup::emoji(Markup::markdown($text)),
        'bbcode' => Markup::emoji(Markup::bbcode($text)),
        'plain' => Markup::emoji(Text::paragraphs($text)),
        default => Markup::emoji($text),
    };
};
