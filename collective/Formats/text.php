<?php
namespace Collective;

/** Only the words, for reading aloud, for printing and for programs that know nothing else. */
return ['title' => 'Plain text', 'about' => 'Only the words', 'icon' => 'type', 'ending' => 'txt', 'type' => 'text/plain; charset=utf-8', 'for' => ['thing', 'export'], 'rank' => 10, 'order' => 25,
    'item' => static function (Thing $thing, array $about): string {
        $body = Markup::written($thing->abroad(), 'plain');
        return ($about['n'] ?? 0 ? "\n\n" . str_repeat('─', 40) . "\n\n" : '') . $thing->headline(200) . "\n" . $thing->author()->title . ', ' . Time::date($thing->published ?: $thing->created, t('j F Y')) . "\n" . $thing->url(true) . "\n" . ($body === '' ? '' : "\n$body\n");
    }];
