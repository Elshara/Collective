<?php
namespace Collective;

/**
 * Says in words what is different between two lists that the program keeps, such as formats that are switched on, or permissions:
 * what it was, and what it is now.
 *
 *     History::differs(['photo' => true, 'song' => false], ['photo' => true, 'poll' => true])  →  ['Songs: no', 'Polls: yes']
 *     History::differs(null, ['member' => ['like' => ['*' => 'never', 'photo' => 'allow']]])  →  ['–', 'Members, Like: Never; Members, Like, Photos: Allowed']
 *     History::differs(['theme' => 'moss', 'tone' => 'auto'], ['theme' => 'berry', 'tone' => 'auto'])  →  ['theme: moss', 'theme: berry']
 */
return function (mixed $was, mixed $became): array {
    $called = static fn (string $part) => match (true) {
        $part === '*' => '',
        Kinds::exists($part) => Kinds::get($part)->called('Many'),
        Roles::exists($part) => Roles::get($part)->called('Many'),
        Actions::exists($part) => Actions::get($part)->called('Do'),
        default => strtr($part, '_', ' '),
    };
    $flat = static function (mixed $value, array $path = []) use (&$flat, $called): array {
        if (is_array($value)) { return array_merge([], ...array_map(static fn ($name, $one) => $flat($one, is_int($name) ? $path : [...$path, $called($name)]), array_keys($value), $value)); }
        if ($value === null || $value === '') { return []; }
        $text = is_bool($value) ? t($value ? 'yes' : 'no') : (['allow' => t('Allowed'), 'never' => t('Never')][(string) $value] ?? (string) $value);
        return [implode(', ', array_filter($path)) . ($path ? ': ' : '') . $text];
    };
    [$old, $new] = [$flat($was), $flat($became)];
    $say = static fn (array $list) => $list ? Text::excerpt(htmlspecialchars(implode('; ', $list)), 400) : '–';
    return [$say(array_values(array_diff($old, $new))), $say(array_values(array_diff($new, $old)))];
};
