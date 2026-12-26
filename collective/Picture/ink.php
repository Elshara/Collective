<?php
namespace Collective;

/**
 * Works out how much of each pixel the first letter of a name covers, or a flower if the letter is not known here: row by
 * row, as numbers from 0 to 1. The drawing takes the given part of the width.
 *
 *     $rows = iterator_to_array(Picture::ink('I', 10, .64));
 *     [count($rows), count($rows[0]), $rows[5][0], $rows[5][5] > .4]  →  [10, 10, 0.0, true]
 */
return function (string $name, int $size, float $part): \Generator {
    $scale = $size / 100 * $part; // so many pixels are one unit of the drawing
    $middle = $size / 2;
    $path = Picture::letter($name);
    $lines = [];
    foreach ($path === null ? [] : Picture::strokes($path) as $line) { foreach ($line as $n => [$x, $y]) { if ($n) { $lines[] = [...$line[$n - 1], $x, $y]; } } }
    $petals = $path === null ? array_map(static fn ($n) => [50 + 21 * sin($n * M_PI / 3), 50 - 21 * cos($n * M_PI / 3)], range(0, 5)) : [];
    // A line is 14 units thick, a petal 44 units wide. The edge of both is half a pixel soft on either side
    $soft = .5 / $scale;
    for ($row = 0; $row < $size; $row++) {
        $y = 50 + ($row + .5 - $middle) / $scale;
        $covered = array_fill(0, $size, 0.0);
        foreach ($lines as [$fromX, $fromY, $toX, $toY]) {
            if ($y < min($fromY, $toY) - 7 - $soft || $y > max($fromY, $toY) + 7 + $soft) { continue; }
            [$wide, $high] = [$toX - $fromX, $toY - $fromY];
            $square = $wide * $wide + $high * $high ?: 1;
            $last = min($size - 1, (int) ceil($middle + (max($fromX, $toX) + 7 + $soft - 50) * $scale));
            for ($column = max(0, (int) ($middle + (min($fromX, $toX) - 7 - $soft - 50) * $scale)); $column <= $last; $column++) {
                $x = 50 + ($column + .5 - $middle) / $scale;
                $along = max(0, min(1, (($x - $fromX) * $wide + ($y - $fromY) * $high) / $square));
                $is = .5 + (7 - hypot($x - $fromX - $along * $wide, $y - $fromY - $along * $high)) * $scale;
                if ($is > $covered[$column]) { $covered[$column] = min(1, $is); }
            }
        }
        foreach ($petals as [$atX, $atY]) {
            for ($column = 0; $column < $size; $column++) {
                $is = .5 + (22 - hypot(50 + ($column + .5 - $middle) / $scale - $atX, $y - $atY)) * $scale;
                if ($is > 0) { $covered[$column] = 1 - (1 - $covered[$column]) * (1 - .51 * min(1, $is)); } // one shines through the other
            }
        }
        yield $covered;
    }
};
