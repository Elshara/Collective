<?php
namespace Collective;

/**
 * Yields the rows of a table, the titles of the columns first. Several tables in one workbook that say in a column "kind"
 * what each line is belong together (this network writes them like that): they are read as one, by the titles of their
 * columns. "sheet" chooses one of them, counted from 0; -1 means all.
 *
 *     $rows = Formats::get('table')->rows(file_called("title;text\nRoses;Red", 'x.csv'));
 *     iterator_to_array($rows, false)  →  [['title', 'text'], ['Roses', 'Red']]
 *     make('post', ['title' => 'P'], ada()); make('product', ['title' => 'Q'], ada());
 *     $book = new Archive(Export::begin(ada(), ['what' => 'mine', 'kinds' => ['post', 'product']], 'workbook')->work(5)->written(), 'x.xlsx');
 *     $rows = iterator_to_array(Formats::get('table')->rows($book), false);
 *     [count($rows), array_search('deal', $rows[0], true) > 0, [$rows[1][1], $rows[2][1]]]  →  [3, true, ['post', 'product']]
 */
return function (Archive $files, array $about = []): \Generator {
    $sheet = Formats::get('table')->sheet($files, $about);
    if ($sheet >= 0) { yield from Sheet::rows($files, $sheet); return; }
    $places = $heads = [];
    foreach (array_keys(Sheet::names($files)) as $n) {
        $heads[$n] = Formats::get('table')->head($files, $n);
        foreach ($heads[$n] as $title) { if ($title !== '') { $places[$title] ??= count($places); } }
    }
    yield 0 => array_map('strval', array_keys($places));
    $at = 0;
    foreach ($heads as $n => $head) {
        foreach (Sheet::rows($files, $n) as $i => $row) {
            if ($i === 0) { continue; }
            $line = array_fill(0, count($places), '');
            foreach ($row as $c => $value) { if (($head[$c] ?? '') !== '') { $line[$places[$head[$c]]] = $value; } }
            yield ++$at => $line;
        }
    }
};
