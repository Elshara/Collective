<?php
namespace Collective;

/**
 * Reads what is in a TAR file: name => size, place.
 *
 *     $head = str_pad(str_pad('a.txt', 100, "\0") . "0000644\0" . "0000000\0" . "0000000\0" . "00000000005\0" . "00000000000\0" . str_repeat(' ', 8) . '0' . str_repeat("\0", 100) . "ustar\0" . '00', 512, "\0");
 *     file_put_contents($path = empty_file(), $head . str_pad('Hello', 512, "\0") . str_repeat("\0", 1024));
 *     Archive::tar($path)['a.txt']['size']  →  5
 *     (new Archive($path, 'x.tar'))->text('a.txt')  →  'Hello'
 */
return function (string $path): array {
    $file = fopen($path, 'rb') ?: throw new Problem(t('This archive is damaged. Please create it again.'));
    $length = (int) filesize($path);
    $entries = [];
    $long = '';
    for ($at = 0; $at + 512 <= $length;) {
        fseek($file, $at);
        $head = (string) fread($file, 512);
        if (trim($head, "\0") === '') { break; }
        $field = static fn (int $from, int $size): string => rtrim(explode("\0", substr($head, $from, $size))[0]);
        $size = ord($head[124]) & 128 ? hexdec(bin2hex(substr($head, 128, 8))) : octdec(trim(substr($head, 124, 12), "\0 "));
        $type = $head[156];
        $name = $long !== '' ? $long : ltrim((substr($head, 257, 5) === 'ustar' && $field(345, 155) !== '' ? $field(345, 155) . '/' : '') . $field(0, 100), '/');
        $long = '';
        if ($type === 'L' || $type === 'x') {
            // A long name comes as an entry of its own before the file
            $text = $size > 0 && $size < 1048576 ? (string) fread($file, (int) $size) : '';
            $long = $type === 'L' ? rtrim($text, "\0") : (preg_match('/^\d+ path=(.*)$/m', $text, $match) ? $match[1] : '');
        } elseif (in_array($type, ['0', "\0", '7'], true) && ! str_ends_with($name, '/')) {
            $entries[mb_check_encoding($name, 'UTF-8') ? $name : mb_convert_encoding($name, 'UTF-8', 'Windows-1252')] = ['size' => (int) $size, 'at' => $at + 512, 'method' => 0, 'path' => $path, 'time' => (int) octdec(trim($field(136, 12)))];
        }
        $at += 512 + (int) (ceil($size / 512) * 512);
    }
    fclose($file);
    return $entries;
};
