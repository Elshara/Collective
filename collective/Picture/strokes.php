<?php
namespace Collective;

/**
 * Turns a path (M, L and C) into lines from point to point, for programs that cannot draw curves.
 *
 *     Picture::strokes('M10 10L20 10M0 0L5 5')  →  [[[10.0, 10.0], [20.0, 10.0]], [[0.0, 0.0], [5.0, 5.0]]]
 *     $line = Picture::strokes('M0 0C0 10 10 10 10 0')[0];
 *     [count($line), end($line)]  →  [17, [10.0, 0.0]]
 */
return function (string $path): array {
    preg_match_all('/([MLC])([^MLC]+)/', $path, $parts, PREG_SET_ORDER);
    $lines = [];
    foreach ($parts as [, $sign, $numbers]) {
        $n = array_map('floatval', preg_split('/[\s,]+/', trim($numbers)));
        if ($sign === 'M') { $lines[] = [[$n[0], $n[1]]]; continue; }
        $line = &$lines[count($lines) - 1];
        if ($sign === 'L') { $line[] = [$n[0], $n[1]]; unset($line); continue; }
        [$x, $y] = end($line);
        for ($step = 1; $step <= 16; $step++) {
            $t = $step / 16; $u = 1 - $t;
            $line[] = [$u ** 3 * $x + 3 * $u * $u * $t * $n[0] + 3 * $u * $t * $t * $n[2] + $t ** 3 * $n[4], $u ** 3 * $y + 3 * $u * $u * $t * $n[1] + 3 * $u * $t * $t * $n[3] + $t ** 3 * $n[5]];
        }
        unset($line);
    }
    return $lines;
};
