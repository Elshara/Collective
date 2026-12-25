<?php
namespace Collective;

/**
 * Calculates a formula. It knows + - * / ^ ( ) and round, floor, ceil, abs, min, max, sum, if, days. Names in braces are
 * replaced by values. Returns null if something is missing or cannot be calculated. No part of it is executed as a program.
 *
 *     Formula::result('{price} * {number}', ['price' => 2.5, 'number' => 4])  →  10.0
 *     Formula::result('2 + 3 * (4 - 1) ^ 2', [])  →  29.0
 *     Formula::result('round({a} / 3, 2)', ['a' => 10])  →  3.33
 *     Formula::result('if({a} > 5, 1, 2)', ['a' => 10])  →  1.0
 *     Formula::result('{missing} + 1', [])  →  null
 *     Formula::result('1 / 0', [])  →  null
 *     Formula::result('system("ls")', [])  →  null
 */
return function (string $formula, array $values): ?float {
    if (strlen($formula) > 2000 || ! preg_match_all('/\s*(\{\w+\}|\d+(?:\.\d+)?|[a-z]+|<=|>=|<>|!=|[-+*\/^(),<>=])/Ai', $formula, $match) || implode('', $match[0]) !== rtrim($formula)) { return null; }
    $tokens = $match[1];
    $i = 0;
    $isWrong = false;
    $read = null;
    $functions = ['round' => static fn ($x, $n = 0) => round($x, (int) $n), 'floor' => 'floor', 'ceil' => 'ceil', 'abs' => 'abs', 'min' => static fn (...$x) => min($x), 'max' => static fn (...$x) => max($x),
        'sum' => static fn (...$x) => array_sum($x), 'if' => static fn ($if, $then, $else = 0.0) => $if ? $then : $else, 'days' => static fn ($from, $to) => floor(($to - $from) / 86400), 'now' => static fn () => time()];
    $power = ['=' => 1, '<>' => 1, '!=' => 1, '<' => 1, '>' => 1, '<=' => 1, '>=' => 1, '+' => 2, '-' => 2, '*' => 3, '/' => 3, '^' => 4];
    $value = static function () use (&$tokens, &$i, &$isWrong, &$read, $values, $functions): float {
        $token = $tokens[$i++] ?? null;
        if ($token === null) { $isWrong = true; return 0.0; }
        if ($token === '-') { return -$read(3); }
        if ($token === '(') { $result = $read(0); if (($tokens[$i++] ?? '') !== ')') { $isWrong = true; } return $result; }
        if ($token[0] === '{') {
            $of = $values[substr($token, 1, -1)] ?? null;
            if (is_array($of)) { $of = $of['amount'] ?? $of['from'] ?? null; }
            if (! is_numeric($of) && ! is_bool($of)) { $isWrong = true; return 0.0; }
            return (float) $of;
        }
        if (is_numeric($token)) { return (float) $token; }
        if (! isset($functions[strtolower($token)]) || ($tokens[$i++] ?? '') !== '(') { $isWrong = true; return 0.0; }
        $arguments = [];
        while (! $isWrong && ($tokens[$i] ?? ')') !== ')') { $arguments[] = $read(0); if (($tokens[$i] ?? '') === ',') { $i++; } }
        $i++;
        try { return (float) $functions[strtolower($token)](...$arguments); } catch (\Throwable $e) { $isWrong = true; return 0.0; }
    };
    $read = static function (int $least) use (&$tokens, &$i, &$isWrong, &$read, $value, $power): float {
        $left = $value();
        while (! $isWrong && isset($tokens[$i], $power[$tokens[$i]]) && $power[$tokens[$i]] > $least) {
            $sign = $tokens[$i++];
            $right = $read($power[$sign] - ($sign === '^' ? 1 : 0));
            if ($sign === '/' && $right == 0) { $isWrong = true; return 0.0; }
            $left = (float) match ($sign) { '+' => $left + $right, '-' => $left - $right, '*' => $left * $right, '/' => $left / $right, '^' => $left ** $right, '=' => $left == $right, '<>', '!=' => $left != $right, '<' => $left < $right, '>' => $left > $right, '<=' => $left <= $right, '>=' => $left >= $right };
        }
        return $left;
    };
    $result = $read(0);
    return $isWrong || $i < count($tokens) || ! is_finite($result) ? null : $result;
};
