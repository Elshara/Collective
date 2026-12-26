<?php
namespace Collective;

/**
 * Makes things of all records, beginning where the last slice has stopped. Returns whether it has come to the end before the
 * time was over. Comments whose post is not there yet wait for join.php.
 *
 *     $import = make('import', ['format' => 'documents', 'options' => ['kinds' => ['article' => 'article']]])->bring([[archive(['a.md' => '# A', 'b.md' => '# B', 'c.md' => '# C'])->path, 'x.zip']]);
 *     $import->unpack(microtime(true) + 5);
 *     [$import->build(0), $import->done, $import->build(microtime(true) + 5), $import->done, $import->counts]  →  [false, 1, true, 3, ['made' => 3]]
 */
return function (Import $import, float $end): bool {
    foreach ($import->records((int) $import->at) as $at => $record) {
        if ($import->begin()) { $import->count($import->take($record)); }
        else { $import->remark((string) ($record['title'] ?: $record['id']), t('The server gave up on this three times.')); }
        $import->at = $at;
        $import->done = (int) $import->done + 1;
        if (microtime(true) > $end) { return $import->done >= $import->total; }
    }
    return true;
};
