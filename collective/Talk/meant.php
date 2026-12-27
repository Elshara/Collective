<?php
namespace Collective;

/**
 * Returns what somebody asks for by name: "make an album called Summer", "new question: Why?", "event: Picnic". The kind, and
 * the words that belong into it; or null.
 *
 *     Person::current(ada()); $meant = static fn ($words) => ($one = Talk::meant($words)) ? [$one['kind']->name, $one['words']] : null;
 *     [$meant('Make an album called Summer 2030'), $meant('new question: Why?'), $meant('Event: Picnic')]  →  [['album', 'Summer 2030'], ['question', 'Why?'], ['event', 'Picnic']]
 *     [$meant('Start a group for bee keepers'), $meant('I made a post')]  →  [['space', 'bee keepers'], null]
 */
return function (string $words): ?array {
    $words = trim($words);
    $names = [];
    foreach (Kind::used() + (Person::current()->may('switch_kind') ? Kind::library() : []) + ['space' => Kinds::get('space'), 'step' => Kinds::get('step')] as $kind) {
        foreach ([$kind->called('one'), ...array_map(static fn ($name) => t((string) $name), (array) $kind->also)] as $name) { $names[mb_strtolower($name)] ??= $kind; }
    }
    uksort($names, static fn ($a, $b) => mb_strlen((string) $b) <=> mb_strlen((string) $a));
    $all = implode('|', array_map(static fn ($name) => preg_quote((string) $name, '/'), array_keys($names)));
    $verbs = implode('|', array_map(static fn ($one) => preg_quote(trim($one), '/'), explode(',', t('make,create,start,write,add,build,begin,plan,new'))));
    $found = preg_match("/^(?:$verbs)\\s+(?:(?:me|us)\\s+)?(?:(?:an?|the|my|our|another)\\s+)?(?:new\\s+)?(?<name>$all)\\b[\\s:–-]*(?:(?:called|named|about|for|with the name)\\s+)?(?<rest>.*)$/isu", $words, $match)
        || preg_match("/^(?<name>$all)\\s*:\\s*(?<rest>\\S.*)$/isu", $words, $match);
    return $found ? ['kind' => $names[mb_strtolower($match['name'])], 'words' => trim($match['rest'], " \t\n\"“”")] : null;
};
