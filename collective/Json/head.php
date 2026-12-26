<?php
namespace Collective;

/**
 * Returns what stands in a JSON file before a long list, without reading the list.
 *
 *     file_put_contents($path = empty_file(), '{"by":{"id":5},"things":[' . str_repeat('{"a":1},', 1000));
 *     Json::head($path, 'things')  →  ['by' => ['id' => 5]]
 *     Json::head(empty_file(), 'things')  →  []
 */
return static function (string $path, string $list, int $most = 5000000): array {
    $file = fopen($path, 'rb');
    $text = '';
    $match = [];
    while (! feof($file) && strlen($text) < $most) {
        $from = max(0, strlen($text) - 200);
        $text .= (string) fread($file, 262144);
        if (preg_match('/,?\s*(?<!\\\\)"' . preg_quote($list, '/') . '"\s*:\s*\[/', $text, $match, PREG_OFFSET_CAPTURE, $from)) { break; }
    }
    fclose($file);
    return $match ? (array) json_decode(substr($text, 0, $match[0][1]) . '}', true) : [];
};
