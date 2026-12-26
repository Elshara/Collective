<?php
namespace Collective;

/** Only the words, for reading aloud, for printing and for programs that know nothing else. */
return ['title' => 'Plain text', 'about' => 'Only the words', 'icon' => 'type', 'ending' => 'txt', 'type' => 'text/plain; charset=utf-8', 'for' => ['idea', 'export'], 'rank' => 10, 'order' => 25,
    'item' => static function (Idea $idea, array $about): string {
        $body = Markup::written($idea->abroad(), 'plain');
        return ($about['n'] ?? 0 ? "\n\n" . str_repeat('─', 40) . "\n\n" : '') . $idea->headline(200) . "\n" . $idea->author()->title . ', ' . Time::date($idea->published ?: $idea->created, t('j F Y')) . "\n" . $idea->url(true) . "\n" . ($body === '' ? '' : "\n$body\n");
    }];
