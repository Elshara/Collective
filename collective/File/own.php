<?php
namespace Collective;

/**
 * Returns a file that the current person has uploaded, or null. Nobody can use the files of others by guessing numbers.
 *
 *     $file = File::add(picture(), 'roses.png', ada());
 *     Person::current(ada());
 *     File::own($file['id'])['name']  →  'roses.png'
 *     Person::current(ben());
 *     File::own($file['id'])  →  null
 */
return function (int $id): ?array {
    $row = $id ? Db::row('SELECT * FROM {file} WHERE id = ? AND person = ? AND state <> \'refused\'', [$id, Person::current()->id]) : null;
    if (! $row || ! Person::current()->id) { return null; }
    $data = json_decode((string) $row['data'], true) ?: [];
    return array_filter(['id' => (int) $row['id'], 'url' => (string) parse_url(Files::url($row['token'], $row['name']), PHP_URL_PATH), 'name' => $row['name'], 'type' => $row['type'], 'size' => (int) $row['size'], 'width' => (int) $row['width'], 'height' => (int) $row['height'], 'duration' => $row['duration'] === null ? null : (float) $row['duration'], 'called' => $data['called'] ?? null, 'poster' => $data['poster'] ?? null]);
};
