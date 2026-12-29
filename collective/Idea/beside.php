<?php
namespace Collective;

/**
 * Puts parts side by side: each is its contents and how wide it is ("half", "third" …). What has room beside the others stands beside them, in a column of its own; what has
 * none stands below what is as wide as itself. So a page has columns without anybody having to make some.
 *
 *     $show = static fn (array $parts) => implode('|', array_map(static fn ($one) => trim(strip_tags(str_replace('<div class="column ', '/<div class="column ', (string) $one))), Idea::beside(array_map(static fn ($part) => [Html::b($part[0]), $part[1]], $parts))));
 *     $show([['a', ''], ['b', 'half'], ['c', 'half'], ['d', 'half'], ['e', '']])  →  'a|/bd/c|e'
 *     $show([['wide', 'two_thirds'], ['x', 'third'], ['wider', 'two_thirds'], ['y', 'third'], ['z', 'third']])  →  '/widewider/xyz'
 *     $show([['a', 'quarter'], ['b', 'half'], ['c', 'quarter'], ['d', 'half'], ['e', 'two_thirds']])  →  '/a/bd/c|/e'
 *
 * Whatever somebody does not see is given empty. Everything else keeps its place, and the others take its room: nobody meets a gap.
 *
 *     $with = static fn (string $first) => (string) Html::join(Idea::beside([[Html::raw($first), 'quarter'], [Html::b('b'), 'half'], [Html::b('c'), 'quarter']]));
 *     [substr_count($with('a'), 'class="column '), str_contains($with('a'), 'is-wider')]  →  [3, false]
 *     [substr_count($with(''), 'class="column '), str_contains($with(''), 'is-wider')]  →  [2, true]
 */
return static function (array $parts): array {
    $sizes = ['three_quarters' => 9, 'two_thirds' => 8, 'half' => 6, 'third' => 4, 'quarter' => 3];
    $shown = $columns = [];
    $end = static function () use (&$shown, &$columns): void {
        $seen = array_filter(array_map(static fn ($column) => [$column[0], array_filter($column[1], static fn ($part) => ! $part->isEmpty())], $columns), static fn ($column) => (bool) $column[1]);
        if ($seen) { $shown[] = Html::div(['class' => ['columns', count($seen) < count($columns) ? 'is-wider' : null]], array_map(static fn ($column) => Html::div(['class' => "column is-$column[0]"], $column[1]), array_values($seen))); }
        $columns = [];
    };
    foreach ($parts as [$part, $width]) {
        $size = $sizes[$width] ?? 12;
        if ($size === 12) { if (! $part->isEmpty()) { $end(); $shown[] = $part; } continue; }
        if ($size > 12 - array_sum(array_column($columns, 0))) {
            // No room beside the others: below the one of the same width that holds the least
            $same = array_filter($columns, static fn ($column) => $column[0] === $size);
            if ($same) {
                $counts = array_map(static fn ($column) => count($column[1]), $same);
                $columns[array_search(min($counts), $counts, true)][1][] = $part;
                continue;
            }
            $end();
        }
        $columns[] = [$size, [$part]];
    }
    $end();
    return $shown;
};
