<?php
namespace Collective;
return ['title' => 'Chart', 'icon' => 'bar-chart', 'group' => 'insert', 'order' => 17, 'about' => 'Drawn from a table, which screen readers read', 'words' => 'graph diagram bars lines pie statistics', 'is' => 'figure.chart',
    'fields' => ['caption' => ['title' => 'What does it show?', 'required' => true, 'most' => 300], 'look' => ['title' => 'Look', 'type' => 'choice', 'required' => true, 'default' => 'bars', 'options' => ['bars' => 'Bars', 'lines' => 'Lines', 'pie' => 'Parts of a whole']],
        'data' => ['title' => 'Numbers', 'type' => 'plain', 'required' => true, 'size' => 'large', 'most' => 100000, 'example' => "Year; Roses; Tulips\n2024; 12; 8\n2025; 18; 11\n2026; 25; 9", 'help' => 'One line for each row, with semicolons, commas or tabs between the values. The first line says what the columns are. Rows from a spreadsheet can be pasted.']],
    'make' => static function (array $values): Html {
        $rows = array_map(static fn ($row) => array_map('trim', $row), iterator_to_array(Table::read($values['data']), false));
        if (count($rows) < 2 || count($rows[0]) < 2) { throw new Problem(t('Two columns and two rows are the least that is needed.'), 'data'); }
        $head = array_shift($rows);
        return Html::figure(['class' => ['chart', $values['look']]], Html::figcaption($values['caption']), Html::table(Html::thead(Html::tr(array_map(static fn ($cell) => Html::th(['scope' => 'col'], $cell), $head))), Html::tbody(array_map(static fn ($row) => Html::tr(array_map(static fn ($cell, $n) => $n === 0 ? Html::th(['scope' => 'row'], $cell) : Html::td($cell), array_slice(array_pad($row, count($head), ''), 0, count($head)), range(0, count($head) - 1))), $rows))));
    },
    'read' => static function (object $node): array {
        $rows = [];
        $walk = static function (array $nodes) use (&$walk, &$rows) { foreach ($nodes as $one) { if (is_object($one)) { if ($one->name === 'tr') { $rows[] = implode('; ', array_map(static fn ($cell) => str_replace(';', ',', trim(Markup::says($cell))), array_filter($one->in, 'is_object'))); } else { $walk($one->in); } } } };
        $walk($node->in);
        return ['caption' => Markup::says(Markup::find([$node], 'figcaption')), 'look' => preg_match('/\b(bars|lines|pie)\b/', $node->has['class'] ?? '', $match) ? $match[1] : 'bars', 'data' => implode("\n", $rows)];
    }];
