<?php
namespace Collective;

/** Writes one thing in the chosen format, and counts it. */
return function (Export $export, Word $format, Thing $thing, array $about, bool $isAnswer = false): void {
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
