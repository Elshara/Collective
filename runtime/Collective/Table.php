<?php
/**
 * Reads and writes tables as spreadsheet programs and address books save them (CSV).
 */
final class Collective_Table {

    /**
     * Returns the rows of a table whose cells are separated by commas, semicolons or tabs.
     *
     * @param string $data  the contents of the file, in any usual character set
     * @return iterable  each row: a list of strings
     */
    public static function read(string $data): iterable {
        $data = ltrim(self::toUtf8($data));
        $firstLine = strtok($data, "\r\n");
        if ($firstLine === false) { return; }
        $counts = array(',' => substr_count($firstLine, ','), ';' => substr_count($firstLine, ';'), "\t" => substr_count($firstLine, "\t"));
        arsort($counts);
        $file = fopen('php://temp', 'r+');
        fwrite($file, $data);
        rewind($file);
        while (($row = fgetcsv($file, 0, key($counts), '"', '')) !== false) {
            if ($row !== array(null)) { yield array_map('strval', $row); }
        }
        fclose($file);
    }

    /** Returns the table as a file that spreadsheet programs open correctly. */
    public static function write(iterable $rows): string {
        $file = fopen('php://temp', 'r+');
        fwrite($file, "\xEF\xBB\xBF"); // without this mark, Excel does not recognize UTF-8
        foreach ($rows as $row) { fputcsv($file, $row, ',', '"', ''); }
        rewind($file);
        return stream_get_contents($file);
    }

    /** Outlook and Excel write files in the character set of the computer or in UTF-16. */
    public static function toUtf8(string $data): string {
        foreach (array("\xEF\xBB\xBF" => 'UTF-8', "\xFF\xFE" => 'UTF-16LE', "\xFE\xFF" => 'UTF-16BE') as $mark => $charset) {
            if (strncmp($data, $mark, strlen($mark)) === 0) { return mb_convert_encoding(substr($data, strlen($mark)), 'UTF-8', $charset); }
        }
        if (isset($data[3]) && $data[1] === "\0" && $data[3] === "\0") { return mb_convert_encoding($data, 'UTF-8', 'UTF-16LE'); }
        if (isset($data[3]) && $data[0] === "\0" && $data[2] === "\0") { return mb_convert_encoding($data, 'UTF-8', 'UTF-16BE'); }
        return mb_check_encoding($data, 'UTF-8') ? $data : mb_convert_encoding($data, 'UTF-8', 'Windows-1252');
    }
}
