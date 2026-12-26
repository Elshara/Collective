<?php
namespace Collective;

/**
 * Writes a line of a calendar. Long ones go on in the next line, after a space; texts are escaped unless told otherwise.
 *
 *     Formats::get('ics')->line('SUMMARY', "Tea; cake,\nand talk")  →  "SUMMARY:Tea\\; cake\\,\\nand talk\r\n"
 *     Formats::get('ics')->line('SUMMARY', '')  →  ''
 *     max(array_map('strlen', explode("\r\n", Formats::get('ics')->line('SUMMARY', str_repeat('ä', 100)))))  →  75
 */
return function (string $name, ?string $value, bool $isText = true): string {
    if ($value === null || $value === '') { return ''; }
    if ($isText) { $value = strtr(str_replace("\r", '', $value), ['\\' => '\\\\', ';' => '\;', ',' => '\,', "\n" => '\n']); }
    $rest = "$name:" . preg_replace('/[\x00-\x08\x0b-\x1f]/', '', $value);
    $lines = [];
    while (strlen($rest) > 75 - ($lines ? 1 : 0)) {
        $part = mb_strcut($rest, 0, 75 - ($lines ? 1 : 0), 'UTF-8');
        $lines[] = $part;
        $rest = substr($rest, strlen($part));
    }
    $lines[] = $rest;
    return implode("\r\n ", $lines) . "\r\n";
};
