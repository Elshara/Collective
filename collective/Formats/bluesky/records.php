<?php
namespace Collective;

/**
 * Reads all entries of an account from its file: name, such as "app.bsky.feed.post/3kab", => values. The account itself is
 * under the name "". The file is a list of pieces with addresses; some of them say which names belong to which pieces.
 * See test/words/Formats/bluesky/read.php
 *
 *     Formats::get('bluesky')->records(empty_file())  →  ['' => ['did' => '']]
 */
return function (string $path): array {
    $file = fopen($path, 'rb');
    $number = static function () use ($file): ?int { for ($value = $shift = 0; ; $shift += 7) { $byte = fgetc($file); if ($byte === false) { return null; } $value |= (ord($byte) & 127) << $shift; if (ord($byte) < 128) { return $value; } } };
    $length = $number();
    if ($length) { fread($file, $length); }
    $pieces = $names = [];
    $account = '';
    while ($length = $number()) {
        $data = '';
        while (strlen($data) < $length && ! feof($file)) { $data .= fread($file, $length - strlen($data)); }
        if (strlen($data) < $length) { break; }
        // An address: version 1, one byte for the form, then 34 bytes for a SHA-256 hash
        $address = substr($data, 0, 36);
        $at = 36;
        $value = Cbor::read($data, $at);
        if (! is_array($value)) { continue; }
        if (isset($value['did'], $value['sig'])) { $account = (string) $value['did']; }
        elseif (isset($value['e']) && is_array($value['e'])) {
            // Names are shortened: only what differs from the one before is written down
            $name = '';
            foreach ($value['e'] as $entry) { $name = substr($name, 0, (int) ($entry['p'] ?? 0)) . ($entry['k'] ?? ''); $names[$name] = $entry['v']['$link'] ?? ''; }
        } elseif (isset($value['$type'])) { $pieces[$address] = $value; }
    }
    fclose($file);
    $records = ['' => ['did' => $account]];
    ksort($names);
    foreach ($names as $name => $address) { if (isset($pieces[$address])) { $records[$name] = $pieces[$address]; } }
    return $records;
};
