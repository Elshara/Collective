<?php
namespace Collective;

/**
 * Returns everything that can be read, in the order in which it is asked whether it knows a file: name => Word.
 *
 *     $names = array_keys(Import::formats());
 *     [in_array('wordpress', $names, true), in_array('kml', $names, true), end($names)]  →  [true, false, 'documents']
 */
return static function (): array {
    $words = array_filter(Formats::all(), static fn ($word) => in_array('import', (array) $word->for, true) && $word->can('read'));
    uasort($words, static fn ($a, $b) => ($a->order ?? 70) <=> ($b->order ?? 70));
    return $words;
};
