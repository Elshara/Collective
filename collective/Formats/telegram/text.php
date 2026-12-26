<?php
namespace Collective;

/**
 * Makes HTML of a message from Telegram, which keeps it as a list of pieces.
 *
 *     Formats::get('telegram')->text(['See ', ['type' => 'bold', 'text' => "red\nones"], ' at ', ['type' => 'text_link', 'text' => 'x', 'href' => 'https://x.example/'], ['type' => 'hashtag', 'text' => '#roses']])  →  '<p>See <strong>red<br>ones</strong> at <a href="https://x.example/">x</a>#roses</p>'
 *     Formats::get('telegram')->text("A\n\nB & C")  →  '<p>A</p><p>B &amp; C</p>'
 */
return function (string|array $text): string {
    $names = ['bold' => 'strong', 'italic' => 'em', 'underline' => 'u', 'strikethrough' => 's', 'code' => 'code', 'blockquote' => 'q'];
    $html = '';
    foreach ((array) $text as $part) {
        $type = is_array($part) ? (string) ($part['type'] ?? '') : '';
        $words = htmlspecialchars(is_array($part) ? (string) ($part['text'] ?? '') : (string) $part, ENT_NOQUOTES);
        if ($type === 'pre') { $html .= "</p><pre><code>$words</code></pre><p>"; continue; }
        $words = str_replace("\n", '<br>', $words);
        $address = $type === 'text_link' ? (string) ($part['href'] ?? '') : ($type === 'link' ? html_entity_decode($words) : ($type === 'mention' ? 'https://t.me/' . ltrim($words, '@') : ''));
        $html .= $address !== '' ? '<a href="' . htmlspecialchars($address) . "\">$words</a>" : (isset($names[$type]) ? "<$names[$type]>$words</$names[$type]>" : $words);
    }
    return str_replace('<p></p>', '', '<p>' . str_replace('<br><br>', '</p><p>', $html) . '</p>');
};
