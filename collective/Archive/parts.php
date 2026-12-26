<?php
namespace Collective;

/**
 * Reads a file in an archive piece by piece.
 *
 *     $files = archive(['long.txt' => str_repeat('Roses ', 100000)]);
 *     $length = 0; foreach ($files->parts('long.txt') as $part) { $length += strlen($part); }
 *     $length  →  600000
 *     iterator_to_array($files->parts('missing.txt'))  →  throws
 */
return function (Archive $files, string $name): \Generator {
    $entry = $files->entries()[$name] ?? throw new Problem(t('The file “{name}” is missing in the archive.', ['name' => $name]));
    if (! empty($entry['locked'])) { throw new Problem(t('This archive is protected with a password. Please create one without.')); }
    if (! in_array($entry['method'], [0, 8], true)) { throw new Problem(t('“{name}” has been packed in a way that cannot be read here.', ['name' => $name])); }
    $file = fopen($entry['path'], 'rb');
    try {
        $at = $entry['at'] ?? null;
        if ($at === null) {
            // The place where a file in a ZIP archive begins is written in front of it
            fseek($file, $entry['head']);
            $head = (string) fread($file, 30);
            if (substr($head, 0, 4) !== "PK\3\4") { throw new Problem(t('This archive is damaged. Please create it again.')); }
            $at = $entry['head'] + 30 + array_sum(unpack('v2', substr($head, 26, 4)));
        }
        fseek($file, $at);
        $left = $entry['packed'] ?? $entry['size'];
        $unpack = $entry['method'] === 8 ? inflate_init(ZLIB_ENCODING_RAW) : null;
        while ($left > 0) {
            $part = fread($file, min($left, 262144));
            if ($part === false || $part === '') { break; }
            $left -= strlen($part);
            if ($unpack) { $part = @inflate_add($unpack, $part, $left > 0 ? ZLIB_SYNC_FLUSH : ZLIB_FINISH); }
            if ($part === false) { throw new Problem(t('This archive is damaged. Please create it again.')); }
            if ($part !== '') { yield $part; }
        }
    } finally {
        fclose($file);
    }
};
