<?php
namespace Collective;

/**
 * Writes a command as somebody would type it; the opposite of Command::read(). What still has to be said is an ellipsis.
 *
 *     Command::spoken('edit', [17], ['title' => 'New title', 'tags' => ['a', 'b'], 'time' => ['from' => '2030-05-01']])  →  'edit 17 --title="New title" --tags=a --tags=b --time.from=2030-05-01'
 *     $values = ['title' => 'Cost: $5 "net" \\ `x`!', 'where' => "it's"];
 *     Command::read(Terminal::split(Command::spoken('post', [], $values)))->values === $values  →  true
 *     Command::spoken('take_out', [17], ['title' => '…'])  →  'take-out 17 --title="…"'
 */
return function (string $word, array $about = [], array $values = []): string {
    $quoted = static fn (string $text) => match (true) {
        preg_match('~^[\w@/.,:+-]+$~D', $text) === 1 => $text,
        ! preg_match('/["$`\\\\!]/', $text) => "\"$text\"",
        default => "'" . str_replace("'", "'\\''", $text) . "'",
    };
    $say = static function (string $name, mixed $value) use (&$say, $quoted): array {
        if (is_array($value)) { return array_merge([], ...array_map(static fn ($key, $one) => $say(is_int($key) ? $name : "$name.$key", $one), array_keys($value), $value)); }
        return $value === null || $value === '' ? [] : ['--' . strtr($name, '_', '-') . '=' . $quoted(is_bool($value) ? ($value ? 'yes' : 'no') : (string) $value)];
    };
    return implode(' ', [Actions::exists($word) ? strtr($word, '_', '-') : $quoted($word), ...array_map(static fn ($one) => $quoted((string) $one), $about), ...array_merge([], ...array_map($say, array_map('strval', array_keys($values)), $values))]);
};
