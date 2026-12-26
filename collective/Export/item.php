<?php
namespace Collective;

/**
 * Writes one thing in the chosen format, and counts it. What the format has no use for is left out: a text in a list of
 * feeds, a person among the entries of a feed.
 *
 *     $post = make('post', ['title' => 'Roses'], ada());
 *     $written = fn ($format, $kinds) => (string) file_get_contents(Export::begin(ada(), ['what' => 'mine', 'kinds' => $kinds], $format)->work(5)->written());
 *     [str_contains($written('opml', ['person', 'post']), 'Roses'), str_contains($written('opml', ['person', 'post']), 'Ada')]  →  [false, true]
 *     [substr_count($written('atom', ['person', 'post']), '<entry>'), substr_count($written('atom', ['person']), '<entry>')]  →  [1, 1]
 */
return function (Export $export, Word $format, Thing $thing, array $about, bool $isAnswer = false): void {
    if ($format->kinds && ! in_array($thing->kind, (array) $format->kinds, true)) { return; }
    if ($format->without && in_array($thing->kind, (array) $format->without, true) && array_diff($about['kinds'], (array) $format->without)) { return; }
    $counts = (array) $export->counts;
    $about = ['n' => ($counts['things'] ?? 0) + ($counts['answers'] ?? 0), 'isAnswer' => $isAnswer] + $about;
    if ($format->can('each')) { $isWritten = $format->each($export, $thing, $about) !== false; }
    else {
        $text = $format->item($thing, $about);
        $isWritten = $text !== '';
        if ($isWritten) { $export->add('', $about['files'] && $format->shows ? $export->inline($text) : $text); }
    }
    if (! $isWritten) { return; }
    $counts = (array) $export->counts;
    $name = $isAnswer ? 'answers' : 'things';
    $counts[$name] = ($counts[$name] ?? 0) + 1;
    $export->counts = $counts;
};
