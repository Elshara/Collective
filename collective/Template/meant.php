<?php
namespace Collective;

/**
 * Returns the template whose name somebody has written, and the words that follow it; or null.
 *
 *     Person::current(ada()); Template::keep(make('event', ['title' => 'Tea'], ada()), 'Weekly tea');
 *     $meant = static fn ($words) => ($one = Template::meant($words)) ? [$one[0]['title'], $one[1]] : null;
 *     [$meant('weekly tea'), $meant('Weekly tea: tomorrow 15:00'), $meant('Weekly teatime')]  →  [['Weekly tea', ''], ['Weekly tea', 'tomorrow 15:00'], null]
 *     Person::current(ben());
 *     $meant('weekly tea')  →  null
 */
return function (string $words): ?array {
    $words = trim($words);
    if ($words === '' || ! Person::current()->id) { return null; }
    $all = Template::all();
    uasort($all, static fn ($a, $b) => mb_strlen($b['title']) <=> mb_strlen($a['title']));
    foreach ($all as $template) { if ($template['title'] !== '' && preg_match('/^' . preg_quote($template['title'], '/') . '(?![\p{L}\p{N}])[\s:,–-]*(.*)$/isu', $words, $match)) { return [$template, trim($match[1], " \t\n.!")]; } }
    return null;
};
