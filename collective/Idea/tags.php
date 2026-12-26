<?php
namespace Collective;

/**
 * Returns the tags of an idea: those that have been entered, and the words with # in its text.
 *
 *     Idea::make('post', ['tags' => ['garden'], 'text' => '<p>My #Roses and #garden, not C#4 or &#39; but #2026goals</p>'])->tags()  →  ['garden', 'Roses', '2026goals']
 *     Idea::make('post', ['text' => 'a <a href="/x#part">link</a>'])->tags()  →  []
 */
return function (Idea $idea): array {
    $tags = [];
    foreach ((array) $idea->tags as $tag) { if (is_string($tag)) { $tags[mb_strtolower($tag)] = $tag; } }
    if (str_contains($idea->text, '#')) {
        preg_match_all('/(?<![\w&\/#])#([\p{L}\p{N}_]*[\p{L}_][\p{L}\p{N}_]*)/u', Text::plain($idea->text), $matches);
        foreach ($matches[1] as $tag) { if (mb_strlen($tag) <= 60) { $tags[mb_strtolower($tag)] ??= $tag; } }
    }
    return array_slice(array_values($tags), 0, 50);
};
