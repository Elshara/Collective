<?php
namespace Collective;

/**
 * Looks at the first lines of a table and guesses what belongs where. Returns for each column its title, examples, and the
 * name of the field (or '').
 *
 *     $file = file_called("Headline;Body;Posted;Price;Nonsense;Start\nRoses;Red;2019-05-01;5 €;x;\nIvy;Green;2019-05-02;6 €;y;\n", 'x.csv');
 *     array_column(Formats::get('table')->columns($file, ['kind' => 'product']), 'field', 'title')  →  ['Headline' => 'title', 'Body' => 'text', 'Posted' => 'published', 'Price' => 'price', 'Nonsense' => '', 'Start' => '']
 *     Formats::get('table')->columns($file, ['kind' => 'product'])[0]['examples']  →  ['Roses', 'Ivy']
 *     array_column(Formats::get('table')->columns(file_called("Name,Start,End date,Location\nA,1,2,3\n", 'x.csv'), ['kind' => 'event']), 'field')  →  ['title', 'time.from', 'time.to', 'spot.address']
 */
return function (Archive $files, array $about = []): array {
    $columns = [];
    foreach (Sheet::rows($files, (int) ($about['sheet'] ?? 0)) as $n => $row) {
        if ($n === 0) { foreach ($row as $title) { $columns[] = ['title' => trim((string) $title), 'examples' => [], 'field' => '']; } continue; }
        foreach ($columns as $c => $column) { $value = trim((string) ($row[$c] ?? '')); if ($value !== '' && count($column['examples']) < 3) { $columns[$c]['examples'][] = Text::excerpt($value, 80); } }
        if ($n > 30) { break; }
    }
    $words = Formats::get('table')->words((string) ($about['kind'] ?? 'article'));
    $used = [];
    foreach ($columns as $c => $column) {
        $name = trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($column['title'])));
        $field = $words[$name] ?? $words[str_replace(' ', '', $name)] ?? '';
        if ($field !== '' && ! isset($used[$field])) { $columns[$c]['field'] = $field; $used[$field] = true; }
    }
    return $columns;
};
