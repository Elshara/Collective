<?php
namespace Collective;

/**
 * Reads a sheet of an Excel file. Dates are given as people and programs can read them, 2027-05-01 14:30.
 *
 *     $main = 'xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"';
 *     $parts['xl/workbook.xml'] = "<workbook $main xmlns:r=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships\"><sheets><sheet name=\"A\" sheetId=\"1\" r:id=\"rId7\"/></sheets></workbook>";
 *     $parts['xl/_rels/workbook.xml.rels'] = '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId7" Type="x" Target="worksheets/sheet1.xml"/></Relationships>';
 *     $parts['xl/sharedStrings.xml'] = "<sst $main><si><t>Name</t></si><si><r><t>Red </t></r><r><t>rose</t></r></si></sst>";
 *     $parts['xl/styles.xml'] = "<styleSheet $main><numFmts><numFmt numFmtId=\"170\" formatCode=\"dd/mm/yyyy hh:mm\"/></numFmts><cellXfs><xf numFmtId=\"0\"/><xf numFmtId=\"14\"/><xf numFmtId=\"170\"/></cellXfs></styleSheet>";
 *     $first = '<row r="1"><c r="A1" t="s"><v>0</v></c><c r="C1" t="inlineStr"><is><t>When</t></is></c></row>';
 *     $third = '<row r="3"><c r="A3" t="s"><v>1</v></c><c r="B3"><v>1.5</v></c><c r="C3" s="1"><v>46508</v></c><c r="D3" s="2"><v>46508.604166667</v></c><c r="E3" t="b"><v>1</v></c></row>';
 *     $parts['xl/worksheets/sheet1.xml'] = "<worksheet $main><sheetData>$first$third</sheetData></worksheet>";
 *     $files = archive($parts, 'a.xlsx');
 *     iterator_to_array(Sheet::xlsx($files, 0), false)  →  [['Name', '', 'When'], ['Red rose', '1.5', '2027-05-01', '2027-05-01 14:30', '1']]
 */
return function (Archive $files, int $sheet = 0): \Generator {
    $id = '';
    $n = 0;
    foreach (Xml::items($files->take('xl/workbook.xml'), ['sheet']) as $one) { if ($n++ === $sheet) { $id = (string) $one->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id']; } }
    $path = 'worksheets/sheet' . ($sheet + 1) . '.xml';
    if ($files->has('~^xl/_rels/workbook\.xml\.rels$~')) { foreach (Xml::items($files->take('xl/_rels/workbook.xml.rels'), ['Relationship']) as $one) { if ((string) $one['Id'] === $id) { $path = (string) $one['Target']; } } }
    $path = str_starts_with($path, '/') ? ltrim($path, '/') : "xl/$path";
    $texts = [];
    if ($files->has('~^xl/sharedStrings\.xml$~')) {
        foreach (Xml::items($files->take('xl/sharedStrings.xml'), ['si']) as $one) { $text = (string) $one->t; foreach ($one->r as $run) { $text .= $run->t; } $texts[] = $text; }
    }
    // Which styles show a number as a date?
    $dates = [];
    if ($files->has('~^xl/styles\.xml$~')) {
        $isDate = array_fill_keys([14, 15, 16, 17, 18, 19, 20, 21, 22, 45, 46, 47], true);
        $n = 0;
        foreach (Xml::items($files->take('xl/styles.xml'), ['numFmt', 'cellXfs']) as $one) {
            if ($one->getName() === 'numFmt') { $isDate[(int) $one['numFmtId']] = (bool) preg_match('/[ymdhs]/i', preg_replace('/"[^"]*"|\\\\.|\[(?!h|m|s)[^\]]*\]/i', '', (string) $one['formatCode'])); continue; }
            foreach ($one->xf as $style) { $dates[$n++] = ! empty($isDate[(int) $style['numFmtId']]); }
        }
    }
    foreach (Xml::items($files->take($path), ['row']) as $row) {
        $cells = [];
        foreach ($row->c as $cell) {
            // "C5" is the third column. Empty cells are not in the file
            $column = 0;
            foreach (str_split(preg_replace('/\d+$/', '', (string) $cell['r'])) as $letter) { if ($letter !== '') { $column = $column * 26 + ord($letter) - 64; } }
            $column = $column ? $column - 1 : count($cells);
            if ($column > 16383) { continue; }
            while (count($cells) < $column) { $cells[] = ''; }
            $value = (string) $cell->v;
            $type = (string) $cell['t'];
            if ($type === 's') { $value = $texts[(int) $value] ?? ''; }
            elseif ($type === 'inlineStr') { $value = (string) $cell->is->t; foreach ($cell->is->r as $run) { $value .= $run->t; } }
            elseif (($type === '' || $type === 'n') && $value !== '' && ! empty($dates[(int) $cell['s']])) {
                $days = (float) $value;
                $time = (int) round(($days - 25569) * 86400);
                $value = $days < 1 ? gmdate('H:i', $time) : gmdate(fmod($days, 1) > 0.00001 ? ($time % 60 ? 'Y-m-d H:i:s' : 'Y-m-d H:i') : 'Y-m-d', $time);
            } elseif ($value !== '' && preg_match('/^-?\d+\.\d{12,}(E[+-]?\d+)?$|E[+-]?\d+$/i', $value)) { $value = (string) round((float) $value, 10); }
            $cells[$column] = $value;
        }
        if (implode('', $cells) !== '') { yield $cells; }
    }
};
