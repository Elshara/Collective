<?php
namespace Collective;

/**
 * Checks a file and keeps it. Returns what a field remembers about it.
 *
 *     $file = File::add(picture(), 'Red roses.png', ada(), ['alt' => 'Roses']);
 *     [$file['name'], $file['type'], $file['width'], $file['alt']]  →  ['red-roses.png', 'image/png', 80, 'Roses']
 *     File::add(file_called('BEGIN', 'My cards.vcf')->path, 'My cards.vcf', ada())['called']  →  'My cards.vcf'
 *     File::add(empty_file(), 'nothing.png', ada())  →  throws
 */
return function (string $path, string $name, Person $person, array $more = []): array {
    $report = File::check($path, $name, $person);
    if ($report['problem']) { throw new Problem($report['problem']); }
    $kept = Files::store($report['path'] ?? $path, $name);
    // The name on the server ends with .bin if the type is unknown; the old name says more to programs that read the file
    $called = strtolower(pathinfo($name, PATHINFO_EXTENSION)) === strtolower(pathinfo($kept['name'], PATHINFO_EXTENSION)) ? null : mb_substr(basename(strtr($name, '\\', '/')), 0, 200);
    $id = (int) Db::insert('file', ['token' => $kept['token'], 'name' => $kept['name'], 'type' => $kept['type'], 'size' => $kept['size'], 'hash' => $report['hash'], 'width' => $kept['width'], 'height' => $kept['height'], 'duration' => $report['duration'] ?? null,
        'person' => $person->id, 'state' => $report['state'], 'report' => json_encode($report['notes'], JSON_UNESCAPED_UNICODE), 'data' => $called === null ? null : json_encode(['called' => $called], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), 'created' => time()]);
    return array_filter(['id' => $id, 'url' => (string) parse_url(Files::url($kept['token'], $kept['name']), PHP_URL_PATH), 'name' => $kept['name'], 'type' => $kept['type'], 'size' => $kept['size'], 'width' => $kept['width'], 'height' => $kept['height'],
        'duration' => $report['duration'] ?? null, 'called' => $called] + $more);
};
