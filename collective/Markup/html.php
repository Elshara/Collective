<?php
namespace Collective;

/**
 * Makes HTML of a text in Markdown, BBCode or without formatting. The result still has to be cleaned.
 *
 *     Markup::html('<b>x</b>', 'html')  →  '<b>x</b>'
 *     Markup::html('a < b', 'plain')  →  '<p>a &lt; b</p>'
 *     Markup::html('**x**', 'markdown')  →  '<p><strong>x</strong></p>'
 *     Markup::html('[b]x[/b]', 'bbcode')  →  '<p><strong>x</strong></p>'
 */
return function (string $text, string $format): string {
    return match ($format) {
        'markdown' => Markup::markdown($text),
        'bbcode' => Markup::bbcode($text),
        'plain' => Text::paragraphs($text),
        default => $text,
    };
};
