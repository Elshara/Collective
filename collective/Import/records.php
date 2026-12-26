<?php
namespace Collective;

/**
 * Returns the records that have been unpacked, one after the other, beginning at a place in the file. The key of each is
 * the place after it.
 *
 *     $import = make('import', ['format' => 'documents'])->bring([[archive(['a.md' => '# A', 'b.md' => '# B'])->path, 'x.zip']]);
 *     $import->unpack(microtime(true) + 5);
 *     $all = iterator_to_array($import->records());
 *     [array_column($all, 'title'), array_column(iterator_to_array($import->records(array_key_first($all))), 'title'), reset($all)['files']]  →  [['A', 'B'], ['B'], []]
 */
return function (Import $import, int $at = 0): \Generator {
    $file = @fopen($import->folder() . '/records', 'rb');
    if (! $file) { return; }
    fseek($file, $at);
    while (($line = fgets($file)) !== false) {
        yield ftell($file) => (array) json_decode($line, true) + ['id' => '', 'url' => '', 'kind' => 'post', 'title' => '', 'text' => '', 'format' => 'html', 'summary' => '', 'tags' => [], 'person' => null, 'published' => null, 'about' => null, 'files' => [], 'values' => [], 'base' => ''];
    }
    fclose($file);
};
