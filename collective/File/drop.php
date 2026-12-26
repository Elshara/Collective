<?php
namespace Collective;

/**
 * Removes a file for good.
 *
 *     $file = File::add(picture(), 'roses.png', ada());
 *     File::drop($file['id']);
 *     [Db::value('SELECT COUNT(*) FROM {file}') == 0, is_file(Files::root() . substr($file['url'], 6))]  →  [true, false]
 */
return static function (int $id): void {
    $token = Db::value('SELECT token FROM {file} WHERE id = ?', [$id]);
    if (! $token) { return; }
    Files::delete((string) $token);
    Db::exec('DELETE FROM {file} WHERE id = ?', [$id]);
};
