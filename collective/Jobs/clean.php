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
    if (count($ids) === 200) { Job::add('clean', $data, 60); }
}];
