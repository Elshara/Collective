<?php
namespace Collective;

/**
 * Reads the lines of a calendar or an address book one after the other: [name, facts, value]. Long lines are put together
 * again, signs that had to be protected become normal ones.
 *
 *     $file = file_called("BEGIN:VEVENT\r\nDTSTART;TZID=\"Europe/Rome\":20270115T090000\r\nSUMMARY:One\\, tw\r\n o\\nthree\r\n", 'x.ics');
 *     iterator_to_array(Formats::get('ics')->lines($file), false)  →  [['BEGIN', [], 'VEVENT'], ['DTSTART', ['TZID' => 'Europe/Rome'], '20270115T090000'], ['SUMMARY', [], "One, two\nthree"]]
 *     $file = file_called("item1.NOTE;ENCODING=QUOTED-PRINTABLE;CHARSET=UTF-8:Gr=C3=\n=BCn\nN:Lovelace;Ada\nTEL;HOME;TYPE=voice:5\n", 'x.vcf');
 *     iterator_to_array(Formats::get('ics')->lines($file), false)  →  [['NOTE', ['ENCODING' => 'QUOTED-PRINTABLE', 'CHARSET' => 'UTF-8'], 'Grün'], ['N', [], 'Lovelace;Ada'], ['TEL', ['TYPE' => 'HOME,voice'], '5']]
 */
return function (Archive $files): \Generator {
    $read = static function (string $line): ?array {
        if (! preg_match('/^(?:[\w-]+\.)?([\w-]+)((?:;(?:"[^"]*"|[^":;])*(?:"[^"]*")?)*):(.*)$/s', $line, $match)) { return null; }
        $facts = [];
        preg_match_all('/;([\w-]+)(?:=((?:"[^"]*"|[^";])*))?/', $match[2], $parts, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);
        foreach ($parts as $part) { [$name, $value] = $part[2] === null ? ['TYPE', $part[1]] : [strtoupper($part[1]), str_replace('"', '', $part[2])]; $facts[$name] = isset($facts[$name]) ? "$facts[$name],$value" : $value; }
        $value = $match[3];
        if (strcasecmp($facts['ENCODING'] ?? '', 'QUOTED-PRINTABLE') === 0) { $value = quoted_printable_decode($value); }
        elseif (strlen($value) < 200000) { $value = preg_replace_callback('/\\\\(.)/s', static fn ($part) => $part[1] === 'n' || $part[1] === 'N' ? "\n" : $part[1], $value); }
        return [strtoupper($match[1]), $facts, $value];
    };
    foreach ($files->names('/\.(ics|ical|ifb|vcf|vcard)$/i') ?: $files->names() as $name) {
        $line = '';
        $isPrinted = false;
        $file = fopen($files->take($name), 'rb');
        while (($next = fgets($file)) !== false) {
            $next = rtrim($next, "\r\n");
            if ($line === '') { $next = preg_replace('/^\xEF\xBB\xBF/', '', $next); }
            if ($isPrinted && str_ends_with($line, '=')) { $line = substr($line, 0, -1) . $next; continue; }
            if ($next !== '' && ($next[0] === ' ' || $next[0] === "\t")) { $line .= substr($next, 1); continue; }
            if ($line !== '' && ($one = $read($line))) { yield $one; }
            $line = $next;
            $isPrinted = (bool) preg_match('/^[^:]*QUOTED-PRINTABLE/i', $line);
        }
        if ($line !== '' && ($one = $read($line))) { yield $one; }
        fclose($file);
    }
};
