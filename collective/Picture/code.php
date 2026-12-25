<?php
namespace Collective;

/**
 * Draws a text as a square code (QR) that phones can read, as SVG. It is worked out here, so no other server learns what
 * is in it.
 *
 *     str_starts_with(Picture::code('https://network.example/'), '<svg class="code" viewBox="0 0 33 33"')  →  true
 *     str_contains(Picture::code(str_repeat('x', 500)), 'viewBox="0 0 93 93"')  →  true
 *     Picture::code(str_repeat('x', 3000))  →  throws
 */
return function (string $text): string {
    // How many bytes of correction each block has, and how many blocks there are: for each size, correction level M
    $correction = [0, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26, 30, 22, 22, 24, 24, 28, 28, 26, 26, 26, 26, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28];
    $blocks = [0, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5, 5, 8, 9, 9, 10, 10, 11, 13, 14, 16, 17, 17, 18, 20, 21, 23, 25, 26, 28, 29, 31, 33, 35, 37, 38, 40, 43, 45, 47, 49];
    $room = static function (int $version): int {
        $modules = (16 * $version + 128) * $version + 64;
        if ($version >= 2) { $marks = intdiv($version, 7) + 2; $modules -= (25 * $marks - 10) * $marks - 55; if ($version >= 7) { $modules -= 36; } }
        return intdiv($modules, 8);
    };
    for ($version = 1; ; $version++) {
        if ($version > 40) { throw new \LengthException('This text is too long for a code'); }
        $capacity = $room($version) - $correction[$version] * $blocks[$version];
        $header = 4 + ($version < 10 ? 8 : 16);
        if (intdiv($header + 7, 8) + strlen($text) <= $capacity && $header + 8 * strlen($text) <= 8 * $capacity) { break; }
    }
    // The text as bits, filled up to the size
    $bits = '0100' . str_pad(decbin(strlen($text)), $version < 10 ? 8 : 16, '0', STR_PAD_LEFT);
    foreach (str_split($text) as $byte) { $bits .= $text === '' ? '' : str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT); }
    $bits .= str_repeat('0', min(4, 8 * $capacity - strlen($bits)));
    $bits .= str_repeat('0', (8 - strlen($bits) % 8) % 8);
    $data = array_map('bindec', str_split($bits, 8));
    for ($fill = 0xEC; count($data) < $capacity; $fill ^= 0xEC ^ 0x11) { $data[] = $fill; }
    // Correction after Reed and Solomon, so that the code can be read even if a part is dirty
    $times = static function (int $x, int $y): int { $z = 0; for ($i = 7; $i >= 0; $i--) { $z = ($z << 1) ^ (($z >> 7) * 0x11D); $z ^= (($y >> $i) & 1) * $x; } return $z; };
    $length = $correction[$version];
    $divisor = array_fill(0, $length - 1, 0);
    $divisor[] = 1;
    for ($i = 0, $root = 1; $i < $length; $i++, $root = $times($root, 2)) { for ($j = 0; $j < $length; $j++) { $divisor[$j] = $times($divisor[$j], $root) ^ ($divisor[$j + 1] ?? 0); } }
    $count = $blocks[$version];
    $all = $room($version);
    $short = $count - $all % $count;
    $size = intdiv($all, $count) - $length;
    $parts = [];
    for ($i = 0, $from = 0; $i < $count; $i++) {
        $part = array_slice($data, $from, $size + ($i < $short ? 0 : 1));
        $from += count($part);
        $rest = array_fill(0, $length, 0);
        foreach ($part as $byte) { $factor = $byte ^ array_shift($rest); $rest[] = 0; foreach ($divisor as $j => $value) { $rest[$j] ^= $times($value, $factor); } }
        $parts[] = [$part, $rest];
    }
    $stream = [];
    for ($i = 0; $i <= $size; $i++) { foreach ($parts as [$part]) { if (isset($part[$i])) { $stream[] = $part[$i]; } } }
    for ($i = 0; $i < $length; $i++) { foreach ($parts as [, $rest]) { $stream[] = $rest[$i]; } }
    // The fixed marks: corners, lines, small squares
    $width = 17 + 4 * $version;
    $dark = $fixed = array_fill(0, $width, array_fill(0, $width, false));
    $set = static function (int $x, int $y, bool $isDark) use (&$dark, &$fixed, $width): void { if ($x >= 0 && $y >= 0 && $x < $width && $y < $width) { $dark[$y][$x] = $isDark; $fixed[$y][$x] = true; } };
    for ($i = 0; $i < $width; $i++) { $set(6, $i, $i % 2 === 0); $set($i, 6, $i % 2 === 0); }
    foreach ([[3, 3], [$width - 4, 3], [3, $width - 4]] as [$cx, $cy]) { for ($y = -4; $y <= 4; $y++) { for ($x = -4; $x <= 4; $x++) { $far = max(abs($x), abs($y)); $set($cx + $x, $cy + $y, $far !== 2 && $far !== 4); } } }
    $places = [];
    if ($version > 1) {
        $marks = intdiv($version, 7) + 2;
        $step = $version === 32 ? 26 : intdiv($version * 4 + $marks * 2 + 1, $marks * 2 - 2) * 2;
        $places = [6];
        for ($i = 0, $at = $width - 7; $i < $marks - 1; $i++, $at -= $step) { array_splice($places, 1, 0, [$at]); }
    }
    $last = count($places) - 1;
    foreach ($places as $i => $cx) { foreach ($places as $j => $cy) { if ($i === 0 && $j === 0 || $i === 0 && $j === $last || $i === $last && $j === 0) { continue; } for ($y = -2; $y <= 2; $y++) { for ($x = -2; $x <= 2; $x++) { $set($cx + $x, $cy + $y, max(abs($x), abs($y)) !== 1); } } } }
    if ($version >= 7) {
        $rest = $version;
        for ($i = 0; $i < 12; $i++) { $rest = ($rest << 1) ^ (($rest >> 11) * 0x1F25); }
        $info = $version << 12 | $rest;
        for ($i = 0; $i < 18; $i++) { $a = $width - 11 + $i % 3; $b = intdiv($i, 3); $set($a, $b, (bool) ($info >> $i & 1)); $set($b, $a, (bool) ($info >> $i & 1)); }
    }
    $format = static function (int $mask) use ($set, $width): void {
        $rest = $mask;
        for ($i = 0; $i < 10; $i++) { $rest = ($rest << 1) ^ (($rest >> 9) * 0x537); }
        $info = ($mask << 10 | $rest) ^ 0x5412;
        $bit = static fn (int $i) => (bool) ($info >> $i & 1);
        for ($i = 0; $i <= 5; $i++) { $set(8, $i, $bit($i)); }
        $set(8, 7, $bit(6)); $set(8, 8, $bit(7)); $set(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) { $set(14 - $i, 8, $bit($i)); }
        for ($i = 0; $i < 8; $i++) { $set($width - 1 - $i, 8, $bit($i)); }
        for ($i = 8; $i < 15; $i++) { $set(8, $width - 15 + $i, $bit($i)); }
        $set(8, $width - 8, true);
    };
    $format(0);
    // The data, in a zigzag from the lower right corner
    $i = 0;
    $total = 8 * count($stream);
    for ($right = $width - 1; $right >= 1; $right -= 2) {
        if ($right === 6) { $right = 5; }
        for ($n = 0; $n < $width; $n++) {
            for ($j = 0; $j < 2; $j++) {
                $x = $right - $j;
                $y = (($right + 1) & 2) === 0 ? $width - 1 - $n : $n;
                if (! $fixed[$y][$x] && $i < $total) { $dark[$y][$x] = (bool) ($stream[$i >> 3] >> (7 - ($i & 7)) & 1); $i++; }
            }
        }
    }
    // Of eight patterns, the one with the fewest large areas is laid over the data
    $masks = [static fn ($x, $y) => ($x + $y) % 2, static fn ($x, $y) => $y % 2, static fn ($x, $y) => $x % 3, static fn ($x, $y) => ($x + $y) % 3, static fn ($x, $y) => (intdiv($x, 3) + intdiv($y, 2)) % 2,
        static fn ($x, $y) => $x * $y % 2 + $x * $y % 3, static fn ($x, $y) => ($x * $y % 2 + $x * $y % 3) % 2, static fn ($x, $y) => (($x + $y) % 2 + $x * $y % 3) % 2];
    $plain = $dark;
    $best = null;
    foreach ($masks as $mask => $rule) {
        $dark = $plain;
        $format($mask);
        for ($y = 0; $y < $width; $y++) { for ($x = 0; $x < $width; $x++) { if (! $fixed[$y][$x] && $rule($x, $y) === 0) { $dark[$y][$x] = ! $dark[$y][$x]; } } }
        $penalty = $count = 0;
        for ($y = 0; $y < $width; $y++) {
            $runs = [0, 0];
            for ($x = 0; $x < $width; $x++) {
                $count += (int) $dark[$y][$x];
                $runs[0] = $x && $dark[$y][$x] === $dark[$y][$x - 1] ? $runs[0] + 1 : 1;
                $runs[1] = $x && $dark[$x][$y] === $dark[$x - 1][$y] ? $runs[1] + 1 : 1;
                foreach ($runs as $run) { $penalty += $run === 5 ? 3 : ($run > 5 ? 1 : 0); }
                if ($x && $y && $dark[$y][$x] === $dark[$y][$x - 1] && $dark[$y][$x] === $dark[$y - 1][$x] && $dark[$y][$x] === $dark[$y - 1][$x - 1]) { $penalty += 3; }
            }
        }
        $penalty += 10 * intdiv((int) abs($count * 20 - $width * $width * 10), $width * $width);
        if ($best === null || $penalty < $best[0]) { $best = [$penalty, $dark]; }
    }
    $path = '';
    foreach ($best[1] as $y => $row) {
        for ($x = 0; $x < $width; $x++) {
            if (! $row[$x]) { continue; }
            for ($end = $x; $end < $width && $row[$end]; $end++) { }
            $path .= 'M' . ($x + 4) . ' ' . ($y + 4) . 'h' . ($end - $x) . 'v1h-' . ($end - $x) . 'z';
            $x = $end;
        }
    }
    $side = $width + 8;
    return "<svg class=\"code\" viewBox=\"0 0 $side $side\" role=\"img\" aria-label=\"" . htmlspecialchars(t('Code for the camera of a phone')) . "\" shape-rendering=\"crispEdges\"><path fill=\"#fff\" d=\"M0 0h{$side}v{$side}H0z\"/><path fill=\"#000\" d=\"$path\"/></svg>";
};
