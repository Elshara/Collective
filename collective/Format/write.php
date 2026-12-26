<?php
namespace Collective;

/**
 * Writes things as one text.
 *
 *     $post = make('post', ['title' => 'Roses', 'text' => '<p>Red</p>'], ada());
 *     $atom = Format::write(Formats::get('atom'), [$post], ['title' => 'New', 'self' => 'https://network.example/feed']);
 *     $feed = simplexml_load_string($atom);
 *     [(string) $feed->title, (string) $feed->entry->title, (string) $feed->entry->content, (string) $feed->entry->author->name]  →  ['New', 'Roses', '<p>Red</p>', 'Ada']
 */
return function (Word $format, iterable $things, array $about = []): string {
    $text = '';
    foreach (Format::parts($format, $things, $about) as $part) { $text .= $part; }
    return $text;
};
