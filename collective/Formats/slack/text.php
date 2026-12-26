<?php
namespace Collective;

/**
 * Makes HTML of a message from Slack, which has signs of its own. $people: number => name.
 *
 *     $text = Formats::get('slack')->part('text');
 *     $text("Hi <@U1>, *see* _this_ ~not~ <https://x.example/|here> &amp; `code`\nTwo <#C5|general> :smile:", ['U1' => 'Ada'])  →  '<p>Hi @Ada, <strong>see</strong> <em>this</em> <s>not</s> <a href="https://x.example/">here</a> &amp; <code>code</code><br>Two #general 😄</p>'
 *     $text("Look:\n```\na < b\n```")  →  "<p>Look:</p>\n<pre><code>a &lt; b</code></pre>"
 */
return function (string $text, array $people = []): string {
    $kept = [];
    $keep = static function (string $html) use (&$kept): string { $kept[] = $html; return "\u{E000}" . (count($kept) - 1) . "\u{E001}"; };
    $text = str_replace(['&lt;', '&gt;', '&amp;'], ["\u{E010}", "\u{E011}", "\u{E012}"], $text);
    $safe = static fn (string $text): string => strtr(htmlspecialchars($text, ENT_NOQUOTES), ["\u{E010}" => '&lt;', "\u{E011}" => '&gt;', "\u{E012}" => '&amp;']);
    $text = preg_replace_callback('/\n?```\n?(.*?)\n?```\n?/s', static fn ($match) => "\n\n" . $keep('<pre><code>' . $safe($match[1]) . '</code></pre>') . "\n\n", $text);
    $text = preg_replace_callback('/`([^`\n]+)`/', static fn ($match) => $keep('<code>' . $safe($match[1]) . '</code>'), $text);
    $text = preg_replace_callback('/<([^<>|\s]+)(?:\|([^<>]*))?>/', static function ($match) use ($people, $keep, $safe) {
        [$what, $title] = [$match[1], $match[2] ?? ''];
        return match (true) {
            $what[0] === '@' => $safe('@' . ($people[substr($what, 1)] ?? ($title ?: substr($what, 1)))),
            $what[0] === '#' => '#' . $safe($title ?: substr($what, 1)),
            $what[0] === '!' => '@' . $safe($title !== '' ? ltrim($title, '@') : strtok(substr($what, 1), '^')),
            default => $keep('<a href="' . htmlspecialchars(strtr($what, ["\u{E010}" => '<', "\u{E011}" => '>', "\u{E012}" => '&'])) . '">' . $safe($title ?: preg_replace('~^(mailto:|https?://)~', '', $what)) . '</a>'),
        };
    }, $text);
    $text = $safe($text);
    foreach (['\*' => 'strong', '_' => 'em', '~' => 's'] as $sign => $name) { $text = preg_replace("/(?<![\\w$sign])$sign(?=\\S)([^\\n]*?\\S)$sign(?![\\w$sign])/u", "<$name>$1</$name>", $text); }
    $text = Markup::emoji($text);
    $html = [];
    foreach (preg_split('/\n\s*\n/', trim($text)) as $part) { $part = trim($part); if ($part !== '') { $html[] = preg_match('/^\x{E000}(\d+)\x{E001}$/u', $part, $match) && str_starts_with($kept[(int) $match[1]], '<pre') ? $part : '<p>' . str_replace("\n", '<br>', $part) . '</p>'; } }
    return preg_replace_callback('/\x{E000}(\d+)\x{E001}/u', static fn ($match) => $kept[(int) $match[1]], implode("\n", $html));
};
