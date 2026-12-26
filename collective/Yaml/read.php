<?php
namespace Collective;

/**
 * Reads YAML, the form in which many programs keep facts at the top of a text file or in settings. Lists, groups, quotes and
 * long texts are understood; references between parts are not.
 *
 *     $text = "title: \"Roses: red\"\ntags: [garden, 'my roses']\nauthor:\n  name: Ada\n  age: 36\n";
 *     $text .= "links:\n  - https://x.example/a  # first\n  - title: B\n    url: /b\ndraft: false\nempty:\n";
 *     Yaml::read($text)  →  ['title' => 'Roses: red', 'tags' => ['garden', 'my roses'], 'author' => ['name' => 'Ada', 'age' => 36], 'links' => ['https://x.example/a', ['title' => 'B', 'url' => '/b']], 'draft' => false, 'empty' => null]
 *     Yaml::read("text: |\n  One\n  Two\nfolded: >-\n  One\n  two\nlong: One\n  two\n")  →  ['text' => "One\nTwo\n", 'folded' => 'One two', 'long' => 'One two']
 *     Yaml::read("- 1\n- - 2\n  - 3\n- {a: 1.5, b: [x]}")  →  [1, [2, 3], ['a' => 1.5, 'b' => ['x']]]
 *     Yaml::read("tags:\n- a\n- b\nday: 2019-05-01")  →  ['tags' => ['a', 'b'], 'day' => '2019-05-01']
 *     Yaml::read('just a text')  →  'just a text'
 */
return function (string $text): mixed {
    $lines = explode("\n", str_replace(["\r\n", "\r", "\t"], ["\n", "\n", '    '], $text));
    $at = 0;
    $key = '/^("(?:[^"\\\\]|\\\\.)*"|\'(?:[^\']|\'\')*\'|[^\s"\'\[{#&*!|>%@`][^\n]*?)\s*:(?:\s+(.*))?$/s';
    $depth = static fn (string $line): int => strlen($line) - strlen(ltrim($line, ' '));
    $skip = static function () use (&$lines, &$at): void { while (isset($lines[$at]) && preg_match('/^\s*(?:#.*|---|\.\.\.)?\s*$/', $lines[$at])) { $at++; } };
    $scalar = static function (string $text): mixed {
        $text = trim($text);
        if ($text !== '' && $text[0] === '"' && str_ends_with($text, '"')) { return json_decode($text) ?? stripcslashes(substr($text, 1, -1)); }
        if ($text !== '' && $text[0] === "'" && str_ends_with($text, "'")) { return str_replace("''", "'", substr($text, 1, -1)); }
        return match (true) { in_array(strtolower($text), ['', '~', 'null'], true) => null, strtolower($text) === 'true' => true, strtolower($text) === 'false' => false, (bool) preg_match('/^[+-]?(0|[1-9]\d{0,17})$/', $text) => (int) $text, (bool) preg_match('/^[+-]?\d+\.\d+$/', $text) => (float) $text, default => $text };
    };
    // Lists and groups in brackets
    $flow = static function (string $text, int &$n) use (&$flow, $scalar): mixed {
        $n += strspn($text, " \n", $n);
        $first = $text[$n] ?? '';
        if ($first === '[' || $first === '{') {
            $list = [];
            for ($n++; $n < strlen($text); ) {
                $n += strspn($text, " \n,", $n);
                if (in_array($text[$n] ?? ']', [']', '}'], true)) { $n++; break; }
                $one = $flow($text, $n);
                $n += strspn($text, " \n", $n);
                if ($first === '{') { if (($text[$n] ?? '') === ':') { $n++; $list[(string) $one] = $flow($text, $n); } else { $list[(string) $one] = null; } } else { $list[] = $one; }
            }
            return $list;
        }
        if (! preg_match('/\G(?:"(?:[^"\\\\]|\\\\.)*"|\'(?:[^\']|\'\')*\'|(?:[^,\[\]{}:]|:(?!\s))*)/s', $text, $match, 0, $n) || $match[0] === '') { $n++; return null; }
        $n += strlen($match[0]);
        return $scalar($match[0]);
    };
    $block = null;
    $value = static function (string $rest, int $indent, bool $isKey) use (&$lines, &$at, &$block, $skip, $depth, $flow, $scalar): mixed {
        $rest = trim(preg_replace('/^(?:[&!]\S*\s*)+/', '', trim($rest)));
        if ($rest === '' || $rest[0] === '#') {
            $skip();
            if (! isset($lines[$at])) { return null; }
            $next = $depth($lines[$at]);
            return $next > $indent || $isKey && $next === $indent && preg_match('/^\s*-(\s|$)/', $lines[$at]) ? $block($next) : null;
        }
        if (preg_match('/^([|>])[\d]*([+-]?)[\d]*\s*(?:#.*)?$/', $rest, $match)) {
            $part = [];
            $from = null;
            for (; isset($lines[$at]) && (trim($lines[$at]) === '' || $depth($lines[$at]) > $indent); $at++) { if (trim($lines[$at]) !== '') { $from ??= $depth($lines[$at]); } $part[] = trim($lines[$at]) === '' ? '' : substr($lines[$at], min((int) $from, $depth($lines[$at]))); }
            $text = implode("\n", $part);
            if ($match[1] === '>') { $text = preg_replace('/(?<=\S)\n(?=\S)/', ' ', $text); }
            return $match[2] === '+' ? "$text\n" : rtrim($text, "\n") . ($match[2] === '-' ? '' : "\n");
        }
        $isOpen = static fn (string $text): bool => $text[0] === '"' ? ! preg_match('/^"(?:[^"\\\\]|\\\\.)*"/s', $text) : ($text[0] === "'" ? ! preg_match("/^'(?:[^']|'')*'/s", $text) : (in_array($text[0], ['[', '{'], true) ? substr_count($text, '[') + substr_count($text, '{') > substr_count($text, ']') + substr_count($text, '}') : false));
        while ($isOpen($rest) && isset($lines[$at])) { $rest .= ' ' . trim($lines[$at++]); }
        if ($rest[0] === '[' || $rest[0] === '{') { $n = 0; return $flow($rest, $n); }
        if ($rest[0] === '"' || $rest[0] === "'") { return $scalar(preg_match('/^(?:"(?:[^"\\\\]|\\\\.)*"|\'(?:[^\']|\'\')*\')/s', $rest, $match) ? $match[0] : $rest); }
        $rest = rtrim(preg_replace('/\s#.*$/', '', $rest));
        while (isset($lines[$at]) && trim($lines[$at]) !== '' && $depth($lines[$at]) > $indent) { $rest .= ' ' . trim($lines[$at++]); }
        return $scalar($rest);
    };
    $block = static function (int $indent) use (&$lines, &$at, &$block, $key, $skip, $depth, $value, $scalar): mixed {
        $skip();
        if (! isset($lines[$at]) || $indent > 200) { return null; }
        $list = [];
        if (preg_match('/^ *-(\s|$)/', $lines[$at])) {
            for (; $skip() ?? isset($lines[$at]) && $depth($lines[$at]) === $indent && preg_match('/^ *-(?:\s+(.*))?$/s', $lines[$at], $match); ) {
                $rest = $match[1] ?? '';
                if ($rest !== '' && (preg_match($key, $rest) || preg_match('/^-(\s|$)/', $rest)) && ! in_array($rest[0], ['[', '{'], true)) { $lines[$at] = substr_replace($lines[$at], ' ', $indent, 1); $list[] = $block($depth($lines[$at])); }
                else { $at++; $list[] = $value($rest, $indent, false); }
            }
            return $list;
        }
        if (! preg_match($key, ltrim($lines[$at]))) { $line = $lines[$at++]; return $value($line, $indent - 1, false); }
        for (; $skip() ?? isset($lines[$at]) && $depth($lines[$at]) >= $indent; ) {
            if ($depth($lines[$at]) > $indent || ! preg_match($key, ltrim($lines[$at]), $match)) { $at++; continue; }
            $at++;
            $list[(string) $scalar($match[1])] = $value($match[2] ?? '', $indent, true);
        }
        return $list;
    };
    $skip();
    return isset($lines[$at]) ? $block($depth($lines[$at])) : null;
};
