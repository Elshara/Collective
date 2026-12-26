<?php
namespace Collective;

/**
 * Reads the list at the end of a ZIP file: name => size, packed size, method, place.
 *
 *     Archive::zip(archive(['a.txt' => 'Hello'])->path)['a.txt']['size']  →  5
 *     Archive::zip(picture())  →  throws
 */
return function (string $path): array {
    $broken = static fn () => new Problem(t('This archive is damaged. Please create it again.'));
    $file = fopen($path, 'rb') ?: throw $broken();
    $length = (int) filesize($path);
    $from = max(0, $length - 65557);
    fseek($file, $from);
    $end = (string) stream_get_contents($file);
    $at = strrpos($end, "PK\5\6");
    if ($at === false || strlen($end) < $at + 22) { throw $broken(); }
    ['count' => $count, 'size' => $size, 'offset' => $offset] = unpack('vcount/Vsize/Voffset', substr($end, $at + 10, 10));
    if (($count === 0xFFFF || $offset === 0xFFFFFFFF || $size === 0xFFFFFFFF) && $at >= 20 && substr($end, $at - 20, 4) === "PK\6\7") {
        // Archives with very many or very large files have a second list end with larger numbers
        fseek($file, unpack('P', substr($end, $at - 12, 8))[1]);
        ['count' => $count, 'size' => $size, 'offset' => $offset] = unpack('Pcount/Psize/Poffset', substr((string) fread($file, 56), 32, 24));
    }
    if ($offset < 0 || $size < 0 || $offset + $size > $length || $size > 200000000) { throw $broken(); }
    fseek($file, $offset);
    $list = $size ? (string) fread($file, $size) : '';
    while (strlen($list) < $size && ! feof($file)) { $list .= fread($file, $size - strlen($list)); }
    fclose($file);
    $entries = [];
    for ($n = 0, $at = 0; $n < $count && substr($list, $at, 4) === "PK\1\2"; $n++) {
        $head = unpack('vflags/vmethod/vclock/vday/Vcrc/Vpacked/Vsize/vname/vextra/vcomment/x8/Voffset', substr($list, $at + 8, 38));
        $name = substr($list, $at + 46, $head['name']);
        $extra = substr($list, $at + 46 + $head['name'], $head['extra']);
        // Numbers that do not fit into 32 bits are in an additional part
        for ($e = 0; $e + 4 <= strlen($extra); $e += 4 + $part['length']) {
            $part = unpack('vid/vlength', substr($extra, $e, 4));
            if ($part['id'] !== 1) { continue; }
            $large = substr($extra, $e + 4, $part['length']);
            foreach (['size', 'packed', 'offset'] as $which) { if ($head[$which] === 0xFFFFFFFF && strlen($large) >= 8) { $head[$which] = unpack('P', $large)[1]; $large = substr($large, 8); } }
        }
        $at += 46 + $head['name'] + $head['extra'] + $head['comment'];
        if (str_ends_with($name, '/')) { continue; }
        if (! mb_check_encoding($name, 'UTF-8')) { $name = mb_convert_encoding($name, 'UTF-8', 'CP850'); }
        $entries[$name] = ['size' => $head['size'], 'packed' => $head['packed'], 'method' => $head['method'], 'head' => $head['offset'], 'locked' => (bool) ($head['flags'] & 1), 'path' => $path,
            'time' => (int) gmmktime($head['clock'] >> 11, $head['clock'] >> 5 & 63, ($head['clock'] & 31) * 2, max(1, $head['day'] >> 5 & 15), max(1, $head['day'] & 31), 1980 + ($head['day'] >> 9))];
    }
    return $entries;
};
