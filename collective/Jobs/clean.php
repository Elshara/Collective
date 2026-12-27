<?php
namespace Collective;

/** What has been deleted can be restored for 30 days. After that it is gone for good, and old notices are as well. */
return ['title' => 'Removes what was deleted long ago', 'every' => 86400, 'do' => static function (array $data): void {
    $now = (int) ($data['now'] ?? time());
    $ids = Db::column('SELECT id FROM {idea} WHERE state = \'deleted\' AND changed < ? AND kind <> \'person\' ORDER BY changed LIMIT 200', [$now - 30 * 86400]);
    foreach ($ids as $id) { Idea::get((int) $id)?->erase(); }
    Db::exec('DELETE FROM {notice} WHERE seen > 0 AND created < ? OR created < ?', [$now - 90 * 86400, $now - 365 * 86400]);
    // Devices on which nobody is signed in any more, and programs whose time is over
    Db::exec('DELETE FROM {pass} WHERE type = \'device\' AND session NOT IN (SELECT id FROM {account_session}) OR type <> \'key\' AND expires > 0 AND expires < ?', [$now]);
    // Keys that have ended keep their name for the history, as long as they could still stand there
    Db::exec('DELETE FROM {pass} WHERE type = \'key\' AND expires > 0 AND expires < ?', [$now - 365 * 86400]);
    // Archives that somebody has imported and copies to take along are kept for a week, pieces of interrupted work for a day
    foreach (glob(Config::privatePath('work') . '/*', GLOB_ONLYDIR | GLOB_NOSORT) ?: [] as $folder) {
        $work = Idea::get((int) basename($folder));
        if (! $work instanceof Work) { $work = Idea::make('import'); $work->id = (int) basename($folder); $work->clear(); }
        elseif ($work->state === 'deleted' || $work->stage !== 'running' && ! $work->every && $work->changed < $now - 7 * 86400) { $work->clear(); if ($work instanceof Export) { $work->erase(); } }
    }
    foreach (array_merge(glob(Files::temporaryDirectory() . '/open-*') ?: [], glob(Files::temporaryDirectory() . '/out-*') ?: []) as $path) { if (filemtime($path) < $now - 86400) { @unlink($path); } }
    if (count($ids) === 200) { Job::add('clean', $data, 60); }
}];
