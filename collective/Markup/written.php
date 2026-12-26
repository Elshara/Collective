<?php
namespace Collective;

/**
 * Writes clean HTML in Markdown, in BBCode or without formatting, for another editor or another network.
 *
 *     Markup::written('<p>Hello <strong>you</strong></p>', 'markdown')  →  'Hello **you**'
 *     Markup::written('<p>Hello <strong>you</strong></p>', 'bbcode')  →  'Hello [b]you[/b]'
 *     Markup::written('<p>Hello <strong>you</strong></p>', 'plain')  →  'Hello you'
 *     Markup::written('<p>Hello <strong>you</strong></p>', 'html')  →  '<p>Hello <strong>you</strong></p>'
 */
return function (string $html, string $format): string {
    return match ($format) {
        'markdown' => trim(Markup::markdown_of(Markup::tree($html)), "\n"),
        'bbcode' => trim(Markup::bbcode_of(Markup::tree($html)), "\n"),
        'plain' => Markup::plain_of(Markup::tree($html)),
        default => $html,
    };
};
