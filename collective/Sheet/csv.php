<?php
namespace Collective;

/**
 * Reads a table whose cells are separated by commas, semicolons or tabs, in any usual character set.
 *
 *     $rows = fn ($text) => iterator_to_array(Sheet::csv(file_called($text, 'x.csv')->path), false);
 *     $rows("\xEF\xBB\xBFName,Text\r\nIvy,\"two\nlines, \"\"quoted\"\"\"\r\n\r\n")  →  [['Name', 'Text'], ['Ivy', "two\nlines, \"quoted\""]]
 *     $rows("Name\tOrt\nIvy\tK\xF6ln")  →  [['Name', 'Ort'], ['Ivy', 'Köln']]
 *     $rows("\xFF\xFE" . mb_convert_encoding("a;b\nü;2", 'UTF-16LE', 'UTF-8'))  →  [['a', 'b'], ['ü', '2']]
 */
return function (string $path): \Generator {
    $file = fopen($path, 'rb');
    $head = (string) fread($file, 1048576);
    $isWide = str_starts_with($head, "\xFF\xFE") || str_starts_with($head, "\xFE\xFF") || substr_count(substr($head, 0, 200), "\0") > 20;
    $isText = ! $isWide && (mb_check_encoding($head, 'UTF-8') || mb_check_encoding(substr($head, 0, -4), 'UTF-8') && strlen($head) === 1048576);
    if (! $isText) {
        // Another character set: convert the whole file
        rewind($file);
        $data = Table::toUtf8((string) stream_get_contents($file));
        fclose($file);
        $file = fopen('php://temp', 'r+');
        fwrite($file, $data);
        $head = substr($data, 0, 65536);
    }
    $head = preg_replace('/^\xEF\xBB\xBF/', '', $head);
    // The separator is the sign that the first line contains most often, outside of quotes
    $line = strtok(preg_replace('/"(?:[^"]|"")*"/', '', substr($head, 0, 65536)), "\r\n") ?: '';
    $signs = [',' => substr_count($line, ','), ';' => substr_count($line, ';'), "\t" => substr_count($line, "\t"), '|' => substr_count($line, '|')];
    arsort($signs);
    rewind($file);
    if (fread($file, 3) !== "\xEF\xBB\xBF") { rewind($file); }
    while (($row = fgetcsv($file, 0, (string) key($signs), '"', '')) !== false) { if ($row !== [null] && implode('', $row) !== '') { yield array_map('strval', $row); } }
    fclose($file);
};
