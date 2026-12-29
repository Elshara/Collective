<?php
namespace Collective;

/**
 * Writes one idea in the chosen format, and counts it. What the format has no use for is left out: a text in a list of
 * feeds, a person among the entries of a feed.
 *
 *     $post = make('post', ['title' => 'Roses'], ada());
 *     $written = fn ($format, $kinds) => (string) file_get_contents(Export::begin(ada(), ['what' => 'mine', 'kinds' => $kinds], $format)->work(5)->written());
 *     [str_contains($written('opml', ['person', 'post']), 'Roses'), str_contains($written('opml', ['person', 'post']), 'Ada')]  →  [false, true]
 *     [substr_count($written('atom', ['person', 'post']), '<entry>'), substr_count($written('atom', ['person']), '<entry>')]  →  [1, 1]
 *
 * Buttons and toolbars go only into the formats that are meant for another network of this kind.
 *
 *     make('toolbar', ['title' => 'My garden', 'stands' => 'menu', 'entries' => [['what' => 'page:search']]], ada());
 *     [str_contains($written('json', ['toolbar']), 'My garden'), str_contains($written('csv', ['toolbar', 'post']), 'My garden')]  →  [true, false]
 */
return function (Export $export, Word $format, Idea $idea, array $about, bool $isAnswer = false): void {
    if ($format->kinds && ! in_array($idea->kind, (array) $format->kinds, true)) { return; }
    // A button or a toolbar works in a network of this kind only
    if ($idea->word()->isTool && ! $format->isWhole) { return; }
    if ($format->without && in_array($idea->kind, (array) $format->without, true) && array_diff($about['kinds'], (array) $format->without)) { return; }
    $counts = (array) $export->counts;
    $about = ['n' => ($counts['ideas'] ?? 0) + ($counts['answers'] ?? 0), 'isAnswer' => $isAnswer] + $about;
    if ($format->can('each')) { $isWritten = $format->each($export, $idea, $about) !== false; }
    else {
        $text = $format->item($idea, $about);
        $isWritten = $text !== '';
        if ($isWritten) { $export->add('', $about['files'] && $format->shows ? $export->inline($text) : $text); }
    }
    if (! $isWritten) { return; }
    $counts = (array) $export->counts;
    $name = $isAnswer ? 'answers' : 'ideas';
    $counts[$name] = ($counts[$name] ?? 0) + 1;
    $export->counts = $counts;
};
