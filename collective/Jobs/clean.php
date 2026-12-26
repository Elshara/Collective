<?php
namespace Collective;

/** What has been deleted can be restored for 30 days. After that it is gone for good, and old notices are as well. */
return ['title' => 'Removes what was deleted long ago', 'every' => 86400, 'do' => static function (array $data): void {
    $now = (int) ($data['now'] ?? time());
    $ids = Db::column('SELECT id FROM {thing} WHERE state = \'deleted\' AND changed < ? AND kind <> \'person\' ORDER BY changed LIMIT 200', [$now - 30 * 86400]);
    foreach ($ids as $id) { Thing::get((int) $id)?->erase(); }
    Db::exec('DELETE FROM {notice} WHERE seen > 0 AND created < ? OR created < ?', [$now - 90 * 86400, $now - 365 * 86400]);
    // Devices on which nobody is signed in any more, and programs whose time is over
    Db::exec('DELETE FROM {pass} WHERE type = \'device\' AND session NOT IN (SELECT id FROM {account_session}) OR expires > 0 AND expires < ?', [$now]);
    // Archives that somebody has imported are kept for a week, pieces of interrupted work for a day
    foreach (glob(Config::volatilePath('imports') . '/*', GLOB_ONLYDIR | GLOB_NOSORT) ?: [] as $folder) {
        $import = Thing::get((int) basename($folder));
        if (! $import instanceof Import) { $import = Thing::make('import'); $import->id = (int) basename($folder); $import->clear(); }
        elseif ($import->state === 'deleted' || $import->stage !== 'running' && $import->changed < $now - 7 * 86400) { $import->clear(); }
    }
    foreach (glob(Files::temporaryDirectory() . '/{open,out}-*', GLOB_BRACE | GLOB_NOSORT) ?: [] as $path) { if (filemtime($path) < $now - 86400) { @unlink($path); } }
    if (count($ids) === 200) { Job::add('clean', $data, 60); }
}];
