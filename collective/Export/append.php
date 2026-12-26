<?php
namespace Collective;

/**
 * Writes something at the end of a file in the folder of the copy. After an interruption, what was written behind the last
 * noted size is cut off again (Export/wake.php).
 *
 *     $export = make('export', [], ada()); $export->append('x', 'abc'); $export->append('x', 'de'); $export->rest();
 *     [file_get_contents($export->folder() . '/x'), $export->sizes['x']]  →  ['abcde', 5]
 */
return function (Export $export, string $name, string $text): void {
    $export->handles[$name] ??= fopen($export->folder() . "/$name", 'ab');
    if (! $export->handles[$name] || fwrite($export->handles[$name], $text) !== strlen($text)) { throw new Problem(t('There is not enough space on the server.')); }
    $sizes = (array) $export->sizes;
    $sizes[$name] = ($sizes[$name] ?? 0) + strlen($text);
    $export->sizes = $sizes;
};
