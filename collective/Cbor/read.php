<?php
namespace Collective;

/**
 * Reads one value in CBOR (RFC 8949) and moves $at behind it. Bytes are returned as they are; the address of another piece of
 * data (tag 42) as ['$link' => bytes].
 *
 *     $read = function (string $hex) { $at = 0; return Cbor::read(hex2bin($hex), $at); };
 *     [$read('00'), $read('1903e8'), $read('3863'), $read('f5'), $read('f6'), $read('6449455446'), $read('fb3ff199999999999a'), $read('f93e00')]  →  [0, 1000, -100, true, null, 'IETF', 1.1, 1.5]
 *     [$read('83010203'), $read('a26161016162820203'), $read('9f018202039f0405ffff')]  →  [[1, 2, 3], ['a' => 1, 'b' => [2, 3]], [1, [2, 3], [4, 5]]]
 *     $read('8201')  →  throws
 */
return function (string $data, int &$at = 0): mixed {
    $broken = static fn () => new Problem(t('This file is damaged.'));
    $take = static function (int $count) use ($data, &$at, $broken): string { if ($count < 0 || $at + $count > strlen($data)) { throw $broken(); } $part = substr($data, $at, $count); $at += $count; return $part; };
    $read = static function (int $depth) use (&$read, $take, $data, &$at, $broken): mixed {
        if ($depth > 200) { throw $broken(); }
        $first = ord($take(1));
        [$sort, $more] = [$first >> 5, $first & 31];
        if ($sort === 7) {
            return match ($more) { 20 => false, 21 => true, 22, 23 => null, 26 => unpack('G', $take(4))[1], 27 => unpack('E', $take(8))[1],
                25 => (static function (int $half) { $sign = $half >> 15 ? -1 : 1; $power = $half >> 10 & 31; $part = $half & 1023; return $power === 0 ? $sign * $part * 2 ** -24 : ($power === 31 ? ($part ? NAN : $sign * INF) : $sign * (1024 + $part) * 2 ** ($power - 25)); })(unpack('n', $take(2))[1]),
                31 => new \stdClass(), default => throw $broken() }; // 31: the end of something whose length was not known
        }
        $number = match (true) { $more < 24 => $more, $more === 24 => ord($take(1)), $more === 25 => unpack('n', $take(2))[1], $more === 26 => unpack('N', $take(4))[1], $more === 27 => unpack('J', $take(8))[1], $more === 31 && $sort > 1 && $sort < 6 => null, default => throw $broken() };
        if ($sort === 0) { return $number; }
        if ($sort === 1) { return -1 - $number; }
        if ($sort === 6) { $value = $read($depth + 1); return $number === 42 && is_string($value) ? ['$link' => ltrim($value, "\0")] : $value; }
        if ($sort === 2 || $sort === 3) {
            if ($number !== null) { return $take($number); }
            for ($text = ''; ! is_object($part = $read($depth + 1)); $text .= $part) { }
            return $text;
        }
        $list = [];
        for ($n = 0; $number === null || $n < $number; $n++) {
            $key = $read($depth + 1);
            if (is_object($key)) { break; }
            if ($sort === 4) { $list[] = $key; } else { $list[is_scalar($key) ? $key : ''] = $read($depth + 1); }
        }
        return $list;
    };
    return $read(0);
};
