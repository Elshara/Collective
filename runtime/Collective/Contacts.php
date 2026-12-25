<?php
/**
 * Reads the address books that mail programs export (Gmail, Outlook, Apple, Thunderbird, Yahoo …): CSV and vCard files.
 */
final class Collective_Contacts {

    /** Most contacts that are read from one file. */
    const MOST = 5000;

    /**
     * Returns the people in an address book.
     *
     * @param string $data  the contents of the file
     * @return array  e-mail address in lower case => name, or '' if the file has none
     */
    public static function read(string $data): array {
        $data = self::toUtf8($data);
        $people = stripos(substr($data, 0, 200), 'BEGIN:VCARD') !== false ? self::fromCards($data) : self::fromTable($data);
        $contacts = array();
        foreach ($people as list($name, $addresses)) {
            foreach ($addresses as $address) {
                $address = trim($address, " \t<>\"'");
                if (count($contacts) >= self::MOST) { return $contacts; }
                if (strlen($address) > 190 || ! filter_var($address, FILTER_VALIDATE_EMAIL, FILTER_FLAG_EMAIL_UNICODE)) { continue; }
                $key = mb_strtolower($address);
                $name = Collective_Text::clean(trim(preg_replace('/\s+/u', ' ', $name)));
                if (! isset($contacts[$key]) || $contacts[$key] === '') { $contacts[$key] = strcasecmp($name, $address) === 0 ? '' : mb_substr($name, 0, 100); }
            }
        }
        return $contacts;
    }

    /** Outlook writes files in the character set of the computer or in UTF-16. */
    private static function toUtf8(string $data): string {
        foreach (array("\xEF\xBB\xBF" => 'UTF-8', "\xFF\xFE" => 'UTF-16LE', "\xFE\xFF" => 'UTF-16BE') as $mark => $charset) {
            if (strncmp($data, $mark, strlen($mark)) === 0) { return mb_convert_encoding(substr($data, strlen($mark)), 'UTF-8', $charset); }
        }
        if (isset($data[3]) && $data[1] === "\0" && $data[3] === "\0") { return mb_convert_encoding($data, 'UTF-8', 'UTF-16LE'); }
        if (isset($data[3]) && $data[0] === "\0" && $data[2] === "\0") { return mb_convert_encoding($data, 'UTF-8', 'UTF-16BE'); }
        return mb_check_encoding($data, 'UTF-8') ? $data : mb_convert_encoding($data, 'UTF-8', 'Windows-1252');
    }

    /** Reads vCard files, versions 2.1 to 4.0. Returns a list of array(name, addresses). */
    private static function fromCards(string $data): array {
        $data = str_replace(array("\r\n", "\r"), "\n", $data);
        $data = preg_replace('/=\n(?=[^\n]*)/', '', $data); // line breaks of the encoding quoted-printable
        $data = preg_replace('/\n[ \t]/', '', $data); // long lines continue on the next one
        $people = array();
        $name = $parts = '';
        $addresses = array();
        foreach (explode("\n", $data) as $line) {
            if (! preg_match('/^(?:[\w-]+\.)?([\w-]+)((?:;[^:]*)?):(.*)$/', $line, $match)) { continue; }
            $property = strtoupper($match[1]);
            $value = $match[3];
            if (stripos($match[2], 'QUOTED-PRINTABLE') !== false) { $value = quoted_printable_decode($value); }
            if (! mb_check_encoding($value, 'UTF-8')) { $value = mb_convert_encoding($value, 'UTF-8', 'Windows-1252'); }
            if ($property === 'BEGIN') { $name = $parts = ''; $addresses = array(); }
            elseif ($property === 'FN') { $name = self::unescape($value); }
            elseif ($property === 'N') { // last name; first name; others
                $words = array_map(array(self::class, 'unescape'), preg_split('/(?<!\\\\);/', $value));
                $parts = trim(($words[1] ?? '') . ' ' . $words[0]);
            } elseif ($property === 'EMAIL') { $addresses[] = preg_replace('/^mailto:/i', '', trim($value)); }
            elseif ($property === 'END' && $addresses) { $people[] = array($name !== '' ? $name : $parts, $addresses); }
        }
        return $people;
    }

    private static function unescape(string $value): string {
        return preg_replace_callback('/\\\\(.)/su', static fn ($match) => $match[1] === 'n' || $match[1] === 'N' ? ' ' : $match[1], $value);
    }

    /** Reads a table of values separated by commas, semicolons or tabs. Its first line usually names the columns. */
    private static function fromTable(string $data): array {
        $firstLine = strtok(ltrim($data), "\r\n");
        if ($firstLine === false) { return array(); }
        $counts = array(',' => substr_count($firstLine, ','), ';' => substr_count($firstLine, ';'), "\t" => substr_count($firstLine, "\t"));
        arsort($counts);
        $separator = key($counts);
        $file = fopen('php://temp', 'r+');
        fwrite($file, ltrim($data));
        rewind($file);
        $titles = null;
        $people = array();
        while (($row = fgetcsv($file, 0, $separator, '"', '')) !== false) {
            if ($row === array(null)) { continue; }
            $addresses = array();
            foreach ($row as $cell) {
                // One cell can hold several addresses, as in Gmail's "a@example.com ::: b@example.com"
                if (strpos((string) $cell, '@') !== false && preg_match_all('/[^\s<>;,:"\'()]+@[^\s<>;,:"\'()]+/u', $cell, $matches)) { $addresses = array_merge($addresses, $matches[0]); }
            }
            if ($titles === null) {
                $titles = $addresses ? array() : array_map(static fn ($title) => mb_strtolower(trim((string) $title)), $row);
                if (! $addresses) { continue; }
            }
            if ($addresses) { $people[] = array(self::nameIn($row, $titles), $addresses); }
        }
        fclose($file);
        return $people;
    }

    /** Finds the name in a row of a table. Titles of columns are known in the languages of the message catalogs with most users. */
    private static function nameIn(array $row, array $titles): string {
        $cell = static function (array $names) use ($row, $titles) {
            foreach ($names as $name) {
                $column = array_search($name, $titles, true);
                if ($column !== false && trim((string) ($row[$column] ?? '')) !== '') { return trim($row[$column]); }
            }
            return '';
        };
        $name = $cell(array('name', 'full name', 'display name', 'anzeigename', 'vollständiger name', 'nom complet', 'nombre completo', 'nome completo', 'nom', 'nombre', 'nome'));
        $first = $cell(array('first name', 'given name', 'vorname', 'prénom', 'primer nombre', 'nome', 'voornaam', 'primeiro nome'));
        $last = $cell(array('last name', 'family name', 'nachname', 'nom de famille', 'apellidos', 'apellido', 'cognome', 'achternaam', 'sobrenome'));
        if ($first !== '' || $last !== '') { return trim("$first $last"); }
        if ($name !== '') { return $name; }
        // No titles: the first cell that is neither an address nor a number
        foreach ($titles ? array() : $row as $value) {
            if (trim((string) $value) !== '' && strpos($value, '@') === false && preg_match('/\p{L}/u', $value)) { return trim($value); }
        }
        return '';
    }
}
