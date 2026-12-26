<?php
namespace Collective;

/**
 * Packs files into a ZIP archive, piece by piece, so that a large one never has to be in the memory or on the disk. Each
 * file is a text, a path, or pieces that come one after the other.
 *
 *     $zip = implode('', iterator_to_array(Archive::pack(['a.txt' => 'Hello', 'more/b.png' => ['path' => picture()], 'c.txt' => (fn () => yield 'Roses')()]), false));
 *     file_put_contents($path = empty_file(), $zip);
 *     $files = new Archive($path, 'x.zip');
 *     [$files->names(), $files->text('a.txt'), $files->text('c.txt'), getimagesizefromstring($files->text('more/b.png'))[0]]  →  [['a.txt', 'more/b.png', 'c.txt'], 'Hello', 'Roses', 80]
 */
return function (iterable $files): \Generator {
    $list = '';
    $count = $at = 0;
    foreach ($files as $name => $file) {
        $name = strtr((string) $name, '\\', '/');
        $time = is_array($file) && isset($file['time']) ? (int) $file['time'] : time();
        $stamp = [(int) gmdate('H', $time) << 11 | (int) gmdate('i', $time) << 5 | (int) gmdate('s', $time) >> 1, max(0, (int) gmdate('Y', $time) - 1980) << 9 | (int) gmdate('n', $time) << 5 | (int) gmdate('j', $time)];
        $start = $at;
        if ($file instanceof \Generator) {
            // Its size is known only afterwards; it is written behind the file
            yield $head = pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0808, 8, $stamp[0], $stamp[1], 0, 0, 0, strlen($name), 0) . $name;
            $at += strlen($head);
            $deflate = deflate_init(ZLIB_ENCODING_RAW);
            $hash = hash_init('crc32b');
            $size = $packed = 0;
            foreach ($file as $part) {
                hash_update($hash, $part);
                $size += strlen($part);
                $part = deflate_add($deflate, $part, ZLIB_NO_FLUSH);
                if ($part !== '') { $packed += strlen($part); yield $part; }
            }
            yield $part = deflate_add($deflate, '', ZLIB_FINISH);
            $packed += strlen($part);
            $crc = hexdec(hash_final($hash));
            yield pack('VVVV', 0x08074b50, $crc, $packed, $size);
            $at += $packed + 16;
            $flags = 0x0808; $method = 8;
        } else {
            $path = is_array($file) ? (string) ($file['path'] ?? '') : '';
            $text = $path === '' ? (string) (is_array($file) ? $file['text'] ?? '' : $file) : '';
            if ($path !== '' && ! is_file($path)) { continue; }
            $size = $path === '' ? strlen($text) : (int) filesize($path);
            $crc = hexdec($path === '' ? hash('crc32b', $text) : hash_file('crc32b', $path));
            $small = $path === '' && $size > 100 ? gzdeflate($text, 6) : null;
            $method = $small !== null && strlen($small) < $size ? 8 : 0;
            if ($method === 8) { $text = $small; }
            $packed = $method === 8 ? strlen($text) : $size;
            yield $head = pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0800, $method, $stamp[0], $stamp[1], $crc, $packed, $size, strlen($name), 0) . $name;
            if ($path === '') { yield $text; }
            else { $from = fopen($path, 'rb'); while (! feof($from)) { yield (string) fread($from, 1048576); } fclose($from); }
            $at += strlen($head) + $packed;
            $flags = 0x0800;
        }
        $extra = $start >= 0xFFFFFFFF ? pack('vvP', 1, 8, $start) : '';
        $list .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 0x031E, $extra === '' ? 20 : 45, $flags, $method, $stamp[0], $stamp[1], $crc, $packed, $size, strlen($name), strlen($extra), 0, 0, 0, 0100644 << 16, min($start, 0xFFFFFFFF)) . $name . $extra;
        $count++;
    }
    yield $list;
    $size = strlen($list);
    if ($count >= 0xFFFF || $at >= 0xFFFFFFFF) { yield pack('VPvvVVPPPP', 0x06064b50, 44, 45, 45, 0, 0, $count, $count, $size, $at) . pack('VVPV', 0x07064b50, 0, $at + $size, 1); }
    yield pack('VvvvvVVv', 0x06054b50, 0, 0, min($count, 0xFFFF), min($count, 0xFFFF), $size, min($at, 0xFFFFFFFF), 0);
};
