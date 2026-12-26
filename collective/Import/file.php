<?php
namespace Collective;

/**
 * Takes over one file: from the archive, from the web, or from the text it came with. It is checked like every other file.
 * Returns what a field remembers about it, or null; then the remarks say why.
 *
 *     $import = Idea::make('import', [], ada()); $import->archive = archive(['img/red.png' => file_get_contents(picture()), 'x' => '']);
 *     $file = $import->file(['source' => 'img/red.png', 'alt' => 'A rose']);
 *     [$file['name'], $file['alt'], $file['type']]  →  ['red.png', 'A rose', 'image/png']
 *     $import->file(['source' => '../img/red.png'], 'posts')['id'] === $file['id']  →  true
 *     [$import->file(['source' => 'img/blue.png']), $import->remarks[0]['why']]  →  [null, 'This file is not in the archive.']
 */
return function (Import $import, array $file, string $base = '', string $from = ''): ?array {
    if (($import->options['files'] ?? true) === false) { return null; }
    $alt = trim((string) ($file['alt'] ?? '')) === '' ? [] : ['alt' => mb_substr(trim((string) $file['alt']), 0, 1500)];
    $where = isset($file['part']) ? ['part' => $file['part']] : $import->address((string) ($file['source'] ?? ''), $base, $from);
    $key = $where ? key($where) . ' ' . reset($where) : '';
    // The same picture can be there twice, under different names
    $ending = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    $called = $ending !== '' && isset(Files::TYPES[$ending]) ? ['name' => mb_substr(Input::clean((string) $file['name']), 0, 150)] : [];
    if (isset($import->taken[$key])) { return $alt + $called + $import->taken[$key]; }
    if ($key !== '' && array_key_exists($key, (array) $import->taken)) { return null; }
    $person = $import->author();
    $name = (string) ($file['name'] ?? '') ?: rawurldecode(basename((string) parse_url($where['web'] ?? '', PHP_URL_PATH)) ?: basename((string) ($where['file'] ?? $where['was'] ?? '')));
    $kept = null;
    $path = '';
    try {
        if (isset($where['part'])) { $path = $import->folder() . '/' . basename($where['part']); }
        elseif (isset($where['web'])) {
            // WordPress remembers small copies of pictures; the original is better, if it is there still
            $addresses = array_unique([preg_replace('~(/wp-content/.*)-\d{2,4}x\d{2,4}(\.\w{3,4})(\?.*)?$~', '$1$2', $where['web']), $where['web']]);
            foreach ($addresses as $address) { $reply = Http::fetch($address, ['timeout' => 10, 'maxSize' => Uploads::largestFile()]); if ($reply['status'] === 200 && $reply['body'] !== '') { break; } }
            if ($reply['status'] !== 200 || $reply['body'] === '') { throw new Problem(t('{address} could not be fetched.', ['address' => $where['web']]) . ($reply['status'] ? " ($reply[status])" : '')); }
            file_put_contents($path = tempnam(Files::temporaryDirectory(), 'open-'), $reply['body']);
        } elseif ($where && $import->open()->has('~^' . preg_quote((string) reset($where), '~') . '$~')) { $path = $import->open()->take(reset($where)); }
        else { throw new Problem(t('This file is not in the archive.')); }
        // The same file once more needs no more room
        $row = Db::row('SELECT id FROM {file} WHERE hash = ? AND person = ? AND state <> \'refused\' ORDER BY id LIMIT 1', [hash_file('sha256', $path), $person->id]);
        if ($row) { $before = Person::current(); Person::current($person); $kept = File::own((int) $row['id']); Person::current($before); }
        $kept ??= File::add($path, $name !== '' ? $name : 'file', $person);
        // What was known about a video or a sound comes along: how long it is, how large, and its picture
        if (preg_match('~^(audio|video)/~', $kept['type'])) {
            $still = ! empty($file['poster']) && empty($kept['poster']) ? $import->file(['source' => (string) $file['poster']], $base, $from) : null;
            $kept = File::note($kept, ['poster' => $still['url'] ?? ''] + array_intersect_key($file, ['duration' => 0, 'width' => 0, 'height' => 0]));
        }
        $import->count('files');
    } catch (Problem $problem) {
        $import->remark($name !== '' ? $name : (string) ($file['source'] ?? ''), $problem->getMessage());
    } finally { if (preg_match('~/(open|out)-[^/]+$~', $path)) { @unlink($path); } }
    $import->taken[$key] = $kept;
    return $kept === null ? null : $alt + $called + $kept;
};
