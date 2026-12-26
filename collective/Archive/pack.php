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
        $start = $at;
        $isLater = $file instanceof \Generator;
        if ($isLater) {
            // Its size is known only afterwards; it is written behind the file
            $method = 8;
            yield $head = Archive::head($name, $time, $method, 0, 0, 0, true);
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
            yield $head = Archive::head($name, $time, $method, $crc, $packed, $size);
            if ($path === '') { yield $text; }
            else { $from = fopen($path, 'rb'); while (! feof($from)) { yield (string) fread($from, 1048576); } fclose($from); }
            $at += strlen($head) + $packed;
        }
        $list .= Archive::listed($name, $time, $method, $crc, $packed, $size, $start, $isLater);
        $count++;
    }
    yield $list;
    yield Archive::ending($count, strlen($list), $at);
};
