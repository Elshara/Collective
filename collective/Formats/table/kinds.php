<?php
namespace Collective;

/**
 * Returns what the lines of a table are: the kind that was chosen, and those that a column "kind" names.
 *
 *     $file = file_called("kind;title\npost;Roses\nevent;Garden\nnonsense;X", 'x.csv');
 *     Formats::get('table')->kinds($file, ['kind' => 'article'])  →  ['article', 'post', 'event']
 */
return function (Archive $files, array $about = []): array {
    $kinds = [(string) ($about['kind'] ?? 'article') => true];
    $at = false;
    foreach (Formats::get('table')->rows($files, $about) as $n => $row) {
        if ($n === 0) { $at = array_search('kind', array_map(static fn ($title) => mb_strtolower(trim((string) $title)), $row), true); if ($at === false) { break; } continue; }
        if ($n > 5000) { break; }
        $kind = trim((string) ($row[$at] ?? ''));
        if ($kind !== '' && ! isset($kinds[$kind]) && Kinds::exists($kind)) { $kinds[$kind] = true; }
    }
    return array_keys($kinds);
};
