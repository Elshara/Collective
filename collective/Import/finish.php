<?php
namespace Collective;

/**
 * Ends the work: says when it was finished, and tells the person if that took a while. The files are kept for some days, in
 * case the person wants to do it once more in another way.
 *
 *     $import = make('import', ['stage' => 'running', 'began' => time() - 600, 'counts' => ['made' => 3]], ada())->finish();
 *     [$import->stage, $import->finished > 0, Db::value('SELECT type FROM {notice}')]  →  ['finished', true, 'import']
 *     $again = make('import', ['stage' => 'running', 'began' => time() - 600, 'every' => 'day', 'seen' => 5, 'counts' => ['same' => 3]], ada())->finish();
 *     [$again->next > time() + 80000, (int) Db::value('SELECT COUNT(*) FROM {notice}')]  →  [true, 1]
 */
return function (Import $import): Import {
    $import->stage = 'finished';
    $import->pass = 'build';
    $import->finished = time();
    $every = Import::every((string) $import->every);
    if ($every) { $import->next = time() + $every; $import->clear(); }
    $made = (int) ($import->counts['made'] ?? 0) + (int) ($import->counts['replaced'] ?? 0);
    if (! $import->seen && (! $import->isWatched || time() - (int) $import->began > 60)) { Notice::send($import->author(), 'import', $import, null, ['made' => $made]); }
    $import->seen = time();
    $import->whole = (int) $import->whole + $made;
    return $import;
};
