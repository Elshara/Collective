<?php
namespace Collective;

/**
 * Reads the entries of a list in a JSON file one after the other, however large the file is. $key is the name of the list;
 * without it, the first list in the file is taken. What stands around it, such as "window.data =", does not matter.
 *
 *     iterator_to_array(Json::items(file_called('window.x = [{"a": 1}, {"a": "[}, \\"2"}, [3, 4], 5, "six", null]', 'x.js')->path))  →  [['a' => 1], ['a' => '[}, "2'], [3, 4], 5, 'six', null]
 *     iterator_to_array(Json::items(file_called('{"name": "x", "list": ["no"], "things": [1, 2]}', 'x.json')->path, 'things'))  →  [1, 2]
 *     iterator_to_array(Json::items(file_called('{"things": 5}', 'x.json')->path, 'things'))  →  []
 */
return function (string $path, string $key = ''): \Generator {
    $file = fopen($path, 'rb');
    $text = (string) fread($file, 262144);
    $more = static function () use ($file, &$text): bool {
        $part = feof($file) ? '' : (string) fread($file, 262144);
        $text .= $part;
        return $part !== '';
    };
    // Where does the list begin?
    $pattern = $key === '' ? '/\[/' : '/(?<!\\\\)"' . preg_quote($key, '/') . '"\s*:\s*\[/';
    while (! preg_match($pattern, $text, $match, PREG_OFFSET_CAPTURE)) {
        $keep = substr($text, -300);
        $text = $keep;
        if (! $more()) { fclose($file); return; }
    }
    $at = $match[0][1] + strlen($match[0][0]);
    while (true) {
        while (($at += strspn($text, " \t\r\n,", $at)) >= strlen($text)) { if (! $more()) { break 2; } }
        if ($text[$at] === ']') { break; }
        // Where does the entry end? Brackets inside of texts do not count
        $start = $at;
        $depth = 0;
        $isText = false;
        while (true) {
            $at += strcspn($text, $isText ? '"\\' : '"{}[],', $at);
            if ($at >= strlen($text)) { if (! $more()) { break; } continue; }
            $sign = $text[$at];
            if ($isText) {
                if ($sign === '\\') { if ($at + 1 >= strlen($text) && ! $more()) { break; } $at += 2; continue; }
                $isText = false;
                $at++;
                if ($depth === 0) { break; }
            } elseif ($sign === '"') { $isText = true; $at++; }
            elseif ($sign === '{' || $sign === '[') { $depth++; $at++; }
            elseif ($sign === ',') { if ($depth === 0) { break; } $at++; }
            elseif ($depth === 0) { break; }
            else { $depth--; $at++; if ($depth === 0) { break; } }
        }
        yield json_decode(substr($text, $start, $at - $start), true, 512, JSON_INVALID_UTF8_SUBSTITUTE | JSON_BIGINT_AS_STRING);
        if ($at > 131072) { $text = substr($text, $at); $at = 0; }
    }
    fclose($file);
};
