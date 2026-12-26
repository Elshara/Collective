<?php
namespace Collective;

/**
 * Reads a sheet of a LibreOffice file.
 *
 *     $cell = fn ($text, $more = '') => "<table:table-cell $more><text:p>$text</text:p></table:table-cell>";
 *     $names = 'xmlns:office="urn:oasis:names:tc:opendocument:xmlns:office:1.0" xmlns:table="urn:oasis:names:tc:opendocument:xmlns:table:1.0" xmlns:text="urn:oasis:names:tc:opendocument:xmlns:text:1.0"';
 *     $files = archive(['mimetype' => 'application/vnd.oasis.opendocument.spreadsheet', 'content.xml' => "<office:document-content $names><office:body><office:spreadsheet><table:table table:name=\"A\"><table:table-row>{$cell('Name')}<table:table-cell table:number-columns-repeated=\"2\"/>{$cell('When')}<table:table-cell table:number-columns-repeated=\"1000\"/></table:table-row><table:table-row table:number-rows-repeated=\"9000\"><table:table-cell/></table:table-row><table:table-row>{$cell('Rose')}{$cell('1,5', 'office:value-type="float" office:value="1.5" table:number-columns-repeated="2"')}{$cell('1.5.27', 'office:value-type="date" office:date-value="2027-05-01T14:30:00"')}</table:table-row></table:table></office:spreadsheet></office:body></office:document-content>"], 'a.ods');
 *     iterator_to_array(Sheet::ods($files, 0), false)  →  [['Name', '', '', 'When'], ['Rose', '1.5', '1.5', '2027-05-01 14:30']]
 */
return function (Archive $files, int $sheet = 0): \Generator {
    Host::needs('xmlreader', 'dom', 'SimpleXML');
    [$office, $table, $texts] = array_map(static fn ($name) => "urn:oasis:names:tc:opendocument:xmlns:$name:1.0", ['office', 'table', 'text']);
    $reader = new \XMLReader();
    $reader->open($files->take('content.xml'), null, LIBXML_NONET | LIBXML_PARSEHUGE);
    $n = -1;
    $goesOn = $reader->read();
    while ($goesOn) {
        if ($reader->nodeType === \XMLReader::ELEMENT && $reader->name === 'table:table') { $n++; if ($n !== $sheet) { $goesOn = $reader->next(); continue; } }
        if ($n !== $sheet || $reader->nodeType !== \XMLReader::ELEMENT || $reader->name !== 'table:table-row') { $goesOn = $reader->read(); continue; }
        $row = simplexml_import_dom($reader->expand(new \DOMDocument()));
        $cells = [];
        foreach ($row->children($table) as $cell) {
            $facts = $cell->attributes($office);
            $lines = [];
            foreach ($cell->children($texts)->p as $line) { $lines[] = trim(strip_tags(preg_replace('~<text:(s|tab|line-break)\b[^>]*/?>~', ' ', (string) $line->asXML()))); }
            $value = match ((string) $facts['value-type']) {
                'float', 'percentage', 'currency' => (string) $facts['value'],
                'date' => rtrim(preg_replace('/(:00)?(\.\d+)?$/', '', strtr((string) $facts['date-value'], 'T', ' '), 1)),
                'boolean' => (string) $facts['boolean-value'] === 'true' ? '1' : '0',
                default => html_entity_decode(implode("\n", $lines), ENT_QUOTES | ENT_XML1, 'UTF-8'),
            };
            $times = max(1, (int) $cell->attributes($table)['number-columns-repeated']);
            if ($value === '' && $times > 200) { break; } // the empty rest of the sheet
            for ($i = 0; $i < min($times, 1000); $i++) { $cells[] = $value; }
        }
        while ($cells && end($cells) === '') { array_pop($cells); }
        if ($cells) { for ($i = 0; $i < min(1000, max(1, (int) $row->attributes($table)['number-rows-repeated'])); $i++) { yield $cells; } }
        $goesOn = $reader->next();
    }
    $reader->close();
};
