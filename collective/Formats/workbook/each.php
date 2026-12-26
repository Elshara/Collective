<?php
namespace Collective;

/**
 * Writes a thing as a line of the sheet for its kind. Numbers and moments are real ones, so that people can count with them.
 *
 *     make('product', ['title' => '=1+1', 'price' => ['amount' => 5, 'currency' => 'EUR'], 'published' => 86400], ada());
 *     $archive = new Archive(Export::begin(ada(), ['what' => 'mine', 'kinds' => ['product']], 'workbook')->work(5)->written(), 'x.xlsx');
 *     $rows = iterator_to_array(Sheet::rows($archive, 0), false);
 *     [array_slice($rows[0], 0, 3), $rows[1][2], str_starts_with($rows[1][array_search('published', $rows[0], true)], '1970-01-02')]  →  [['id', 'kind', 'title'], '=1+1', true]
 */
return function (Export $export, Thing $thing, array $about): bool {
    $columns = Format::columns([$thing->kind], ! empty($about['mails']));
    $safe = static fn (string $text) => htmlspecialchars(preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', mb_substr($text, 0, 32000)) ?? '', ENT_XML1 | ENT_COMPAT, 'UTF-8');
    $cell = static function (mixed $value, string $style = '') use ($safe): string {
        if ($value instanceof \DateTimeImmutable) { $time = $value->getTimestamp(); return '<c s="2"><v>' . round(($time + Time::zone()->getOffset($value)) / 86400 + 25569, 9) . '</v></c>'; }
        return is_int($value) || is_float($value) ? "<c><v>$value</v></c>" : "<c$style t=\"inlineStr\"><is><t xml:space=\"preserve\">" . $safe((string) $value) . '</t></is></c>';
    };
    $sheet = ".sheet $thing->kind";
    if (! isset($export->grows[$sheet])) {
        $widths = implode('', array_map(static fn ($name, $n) => '<col min="' . ($n + 1) . '" max="' . ($n + 1) . '" width="' . (['id' => 8, 'title' => 40, 'text' => 60, 'url' => 40, 'kind' => 10, 'tags' => 20, 'published' => 17, 'changed' => 17][$name] ?? 14) . '" customWidth="1"/>', $columns, array_keys($columns)));
        $export->add($sheet, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>' . $widths . '</cols><sheetData><row>' . implode('', array_map(static fn ($name) => $cell($name, ' s="1"'), $columns)) . '</row>');
    }
    $export->add($sheet, '<row>' . implode('', array_map(static fn ($value) => $cell($value), Format::cells($thing, $columns))) . '</row>');
    return true;
};
