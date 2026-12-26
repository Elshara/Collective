<?php
namespace Collective;

/**
 * Makes HTML of the text of a post on X: the shortened addresses are replaced by the real ones, names lead to X.
 *
 *     $text = Formats::get('x')->part('text');
 *     $text(['full_text' => 'Hi @ben &amp; all https://t.co/a https://t.co/b', 'entities' => ['urls' => [['url' => 'https://t.co/a', 'expanded_url' => 'https://x.example/roses']]], 'extended_entities' => ['media' => [['url' => 'https://t.co/b']]]])  →  '<p>Hi <a href="https://x.com/ben">@ben</a> &amp; all <a href="https://x.example/roses" rel="nofollow ugc noopener">x.example/roses</a></p>'
 */
return function (array $post): string {
    $text = html_entity_decode((string) ($post['full_text'] ?? $post['text'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    foreach ((array) ($post['entities']['urls'] ?? []) as $url) { $text = str_replace((string) ($url['url'] ?? ' '), (string) ($url['expanded_url'] ?? $url['url'] ?? ''), $text); }
    foreach ((array) ($post['extended_entities']['media'] ?? $post['entities']['media'] ?? []) as $media) { $text = str_replace((string) ($media['url'] ?? ' '), '', $text); }
    $parts = preg_split('~(<a\b.*?</a>)~s', Text::paragraphs(trim($text)), -1, PREG_SPLIT_DELIM_CAPTURE);
    foreach ($parts as $n => $part) { if ($n % 2 === 0) { $parts[$n] = preg_replace('/(?<![\w\/&@.])@(\w{1,15})\b/', '<a href="https://x.com/$1">@$1</a>', $part); } }
    return implode('', $parts);
};
