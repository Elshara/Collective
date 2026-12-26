<?php
namespace Collective;

/**
 * Ends the work: says when it was finished, when it is done anew, and tells the person if they were not looking.
 *
 *     $export = make('export', ['stage' => 'running', 'began' => time() - 600, 'every' => 'day'], ada())->finish();
 *     [$export->stage, $export->next > time() + 80000, Db::value('SELECT type FROM {notice}')]  →  ['finished', true, 'export']
 *     $export->finish();
 *     (int) Db::value('SELECT COUNT(*) FROM {notice}')  →  1
 */
return function (Work $work): Work {
    $work->stage = 'finished';
    $work->pass = null;
    $work->finished = time();
    $every = Work::every((string) $work->every);
    $work->next = $every ? time() + $every : null;
    if (! $work->seen && (! $work->isWatched || time() - (int) $work->began > 60)) { Notice::send($work->author(), $work->kind, $work); }
    $work->seen = time();
    return $work;
};
