<?php
namespace Collective;
return ['title' => 'Table', 'icon' => 'table', 'group' => 'insert', 'order' => 10, 'bar' => 2, 'about' => 'With as many rows and columns as you need', 'words' => 'grid rows columns cells',
    'fields' => ['columns' => ['title' => 'Columns', 'type' => 'number', 'required' => true, 'least' => 1, 'most' => 40, 'default' => 3], 'rows' => ['title' => 'Rows', 'type' => 'number', 'required' => true, 'least' => 1, 'most' => 500, 'default' => 3],
        'head' => ['title' => 'The first row says what the columns contain', 'type' => 'yes', 'default' => true], 'side' => ['title' => 'The first column says what the rows contain', 'type' => 'yes'], 'caption' => ['title' => 'Caption', 'most' => 500], 'data' => ['title' => 'Or paste rows from a spreadsheet', 'type' => 'plain', 'most' => 500000, 'group' => 'More']],
    'takes' => ['data'],
    'guess' => static fn (string $text): array => str_contains($text, "\t") ? ['data' => $text] : ['data' => ''],
    'make' => static function (array $values): Html {
        $rows = trim((string) $values['data'], "\r\n") === '' ? array_fill(0, (int) $values['rows'], array_fill(0, (int) $values['columns'], '')) : iterator_to_array(Table::read($values['data']), false);
        $most = max(array_map('count', $rows));
        // The caret goes into the first cell
        if (trim(implode('', array_map('implode', $rows))) === '') { $rows[0][0] = '{}'; }
        $line = static fn (array $cells, bool $isHead) => Html::tr(array_map(static fn ($n) => $isHead ? Html::th(['scope' => 'col'], (string) ($cells[$n] ?? '')) : ($n === 0 && $values['side'] ? Html::th(['scope' => 'row'], (string) ($cells[$n] ?? '')) : Html::td((string) ($cells[$n] ?? ''))), range(0, $most - 1)));
        $head = $values['head'] ? array_shift($rows) : null;
        return Html::table($values['caption'] ? Html::caption($values['caption']) : null, $head === null ? null : Html::thead($line($head, true)), Html::tbody(array_map(static fn ($cells) => $line($cells, false), $rows ?: [array_fill(0, $most, '')])));
    }];
