<?php
namespace Collective;

/**
 * Returns what an archive contains: name => size and place. Folders, and files that computers add by themselves, are left
 * out. The names cannot lead out of a folder.
 *
 *     $files = archive(['a.txt' => 'Hello', 'more/b.txt' => 'B', '__MACOSX/._a.txt' => 'x', '../../evil.txt' => 'x']);
 *     array_map(fn ($entry) => $entry['size'], $files->entries())  →  ['a.txt' => 5, 'more/b.txt' => 1, 'evil.txt' => 1]
 *     array_keys(file_called('Hello', 'roses.txt')->entries())  →  ['roses.txt']
 */
return function (Archive $files): array {
    if ($files->entries !== null) { return $files->entries; }
    $read = Archive::type($files->path);
    $entries = match ($read) {
        'zip' => Archive::zip($files->path),
        'tar' => Archive::tar($files->path),
        'gz' => Archive::unpacked($files),
        '7z', 'rar', 'bz2' => throw new Problem(t('Files of the type {type} cannot be opened here. Please pack them as ZIP.', ['type' => strtoupper($read)])),
        default => [basename($files->name) => ['size' => (int) filesize($files->path), 'at' => 0, 'method' => 0, 'path' => $files->path]],
    };
    $clean = [];
    foreach ($entries as $name => $entry) {
        $name = implode('/', array_filter(explode('/', strtr((string) $name, '\\', '/')), static fn ($part) => ! in_array($part, ['', '.', '..'], true)));
        if ($name === '' || preg_match('~(^|/)(__MACOSX/|\._|\.DS_Store$|Thumbs\.db$|desktop\.ini$)~i', $name)) { continue; }
        $clean[$name] = $entry;
    }
    return $files->entries = $clean;
};
