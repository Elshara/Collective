<?php
namespace Collective;

/**
 * Yields the finished file, or a part of it, piece by piece. Where a picture has disappeared in the meantime there are
 * zeros, so that everything else stays in its place.
 *
 *     make('post', ['title' => 'Roses'], ada());
 *     $export = Export::begin(ada(), ['what' => 'mine'], 'markdown')->work(5);
 *     $all = implode('', iterator_to_array($export->pieces(), false));
 *     [strlen($all) === $export->size, implode('', iterator_to_array($export->pieces(4, 9), false)) === substr($all, 4, 6)]  →  [true, true]
 */
return function (Export $export, int $first = 0, ?int $last = null): \Generator {
    $last ??= (int) $export->size - 1;
    $at = 0;
    foreach ($export->segments() as [$path, $from, $length]) {
        $begin = max($first, $at); $end = min($last, $at + $length - 1);
        if ($begin <= $end) {
            $file = is_file($path) ? @fopen($path, 'rb') : false;
            if ($file) { fseek($file, $from + $begin - $at); }
            for ($left = $end - $begin + 1; $left > 0; ) {
                $piece = $file ? (string) fread($file, min($left, 262144)) : '';
                if ($piece === '') { $piece = str_repeat("\0", min($left, 262144)); }
                $left -= strlen($piece);
                yield $piece;
            }
            if ($file) { fclose($file); }
        }
        $at += $length;
        if ($at > $last) { return; }
    }
};
