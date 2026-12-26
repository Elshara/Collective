<?php
namespace Collective;

/**
 * Returns the rows of a simple table with their cells, or null if it has joined cells or more than a line in a cell, which
 * Markdown cannot write.
 *
 *     count(Markup::rows_of(Markup::tree('<table><thead><tr><th>a</th></tr></thead><tbody><tr><td>1</td></tr></tbody></table>')[0]))  →  2
 *     Markup::rows_of(Markup::tree('<table><tbody><tr><td colspan="2">a</td></tr></tbody></table>')[0])  →  null
 */
return function (object $table): ?array {
    $rows = [];
    foreach ($table->in as $part) {
        if (is_string($part)) { continue; }
        foreach ($part->name === 'tr' ? [$part] : $part->in as $row) {
            if (is_string($row)) { continue; }
            if ($row->name !== 'tr') { return null; }
            $cells = array_values(array_filter($row->in, 'is_object'));
            foreach ($cells as $cell) {
                if (array_diff(array_keys($cell->has), ['style', 'scope']) || isset($cell->has['style']) && ! preg_match('/^text-align:\s*\w+$/', $cell->has['style'])) { return null; }
                if (array_filter($cell->in, static fn ($one) => is_object($one) && Elements::find($one->name)?->isBlock)) { return null; }
            }
            $rows[] = $cells;
        }
    }
    // The first row has to be the head, and all rows have to be equally long
    return $rows && $rows[0] && $rows[0][0]->name === 'th' && count(array_unique(array_map('count', $rows))) === 1 ? $rows : null;
};
