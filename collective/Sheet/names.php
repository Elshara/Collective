<?php
namespace Collective;

/**
 * Returns the names of the sheets in a file.
 *
 *     $files = archive(['xl/workbook.xml' => '<workbook xmlns="urn:m" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Roses" sheetId="1" r:id="rId1"/><sheet name="Pots" sheetId="2" r:id="rId2"/></sheets></workbook>']);
 *     Sheet::names($files)  →  ['Roses', 'Pots']
 *     Sheet::names(file_called("a,b\n", 'x.csv'))  →  ['x']
 */
return function (Archive $files): array {
    $type = Sheet::type($files);
    $names = [];
    if ($type === 'xlsx') { foreach (Xml::items($files->take('xl/workbook.xml'), ['sheet']) as $sheet) { $names[] = (string) $sheet['name']; } }
    elseif ($type === 'ods') {
        $reader = new \XMLReader();
        $reader->open($files->take('content.xml'), null, LIBXML_NONET | LIBXML_PARSEHUGE);
        while ($reader->read()) { if ($reader->nodeType === \XMLReader::ELEMENT && $reader->name === 'table:table') { $names[] = (string) $reader->getAttribute('table:name'); } }
        $reader->close();
    } else { $names[] = pathinfo($files->name, PATHINFO_FILENAME); }
    return $names;
};
