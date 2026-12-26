<?php
namespace Collective;

/**
 * Replaces words in the title and in the text, but never within the tags of HTML.
 *
 *     $post = make('post', ['title' => 'Red rose', 'text' => '<p title="rose">A rose is a Rose</p>'], ada());
 *     Action::run('replace', $post, ['find' => 'rose', 'by' => 'tulip'], ada());
 *     [$post->title, $post->text]  →  ['Red tulip', '<p title="rose">A tulip is a tulip</p>']
 */
return function (Idea $idea, array $values): void {
    $find = '/' . preg_quote((string) $values['find'], '/') . '/u' . (empty($values['case']) ? 'i' : '');
    $by = addcslashes((string) ($values['by'] ?? ''), '\\$');
    $idea->title = preg_replace($find, $by, $idea->title) ?? $idea->title;
    $parts = preg_split('/(<[^>]*>)/', $idea->text, -1, PREG_SPLIT_DELIM_CAPTURE);
    $find = '/' . preg_quote(htmlspecialchars((string) $values['find'], ENT_NOQUOTES), '/') . '/u' . (empty($values['case']) ? 'i' : '');
    foreach ($parts as $i => $part) { if ($i % 2 === 0) { $parts[$i] = preg_replace($find, htmlspecialchars($by, ENT_NOQUOTES), $part) ?? $part; } }
    if (($text = implode('', $parts)) !== $idea->text) { $idea->set(['text' => $text]); }
};
