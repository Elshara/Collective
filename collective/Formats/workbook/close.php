<?php
namespace Collective;

/** Adds what a workbook needs around its sheets. */
return function (Export $export, array $about): void {
    $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    $safe = static fn (string $text) => htmlspecialchars($text, ENT_XML1 | ENT_COMPAT, 'UTF-8');
    $names = array_values(array_filter(array_keys((array) $export->grows), static fn ($name) => str_starts_with($name, '.sheet ')));
    $types = $sheets = $links = '';
    foreach ($names as $n => $name) {
        $n++;
        $kind = Kinds::get(substr($name, 7));
        $title = trim(mb_substr(preg_replace('~[\[\]:*?/\\\\]~', ' ', t((string) $kind->plural)), 0, 28));
        $export->put("xl/worksheets/sheet$n.xml", $export->part($name) . '</sheetData></worksheet>');
        $types .= "<Override PartName=\"/xl/worksheets/sheet$n.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>";
        $sheets .= '<sheet name="' . $safe($title) . "\" sheetId=\"$n\" r:id=\"rId$n\"/>";
        $links .= "<Relationship Id=\"rId$n\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet$n.xml\"/>";
    }
    $n = count($names) + 1;
    $export->put('[Content_Types].xml', $head . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' . $types . '</Types>');
    $export->put('_rels/.rels', $head . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $export->put('xl/workbook.xml', $head . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>' . $sheets . '</sheets></workbook>');
    $export->put('xl/_rels/workbook.xml.rels', $head . "<Relationships xmlns=\"http://schemas.openxmlformats.org/package/2006/relationships\">$links<Relationship Id=\"rId$n\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles\" Target=\"styles.xml\"/></Relationships>");
    // 0: as it is, 1: the line at the top, 2: a moment
    $export->put('xl/styles.xml', $head . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/><xf numFmtId="22" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');
};
