<?php
namespace Collective;

/**
 * Removes a file for good, and the picture that was made of it.
 *
 *     $file = File::add(picture(), 'roses.png', ada());
 *     File::drop($file['id']);
 *     [Db::value('SELECT COUNT(*) FROM {file}') == 0, is_file(Files::root() . substr($file['url'], 6))]  →  [true, false]
 */
return static function (int $id): void {
    $row = Db::row('SELECT token, data, person FROM {file} WHERE id = ?', [$id]);
    if (! $row) { return; }
    Files::delete((string) $row['token']);
    Db::exec('DELETE FROM {file} WHERE id = ?', [$id]);
    $poster = explode('/', (string) (json_decode((string) $row['data'], true)['poster'] ?? ''))[3] ?? '';
    if ($poster !== '') { File::drop((int) Db::value('SELECT id FROM {file} WHERE token = ? AND person = ?', [$poster, $row['person']])); }
};
