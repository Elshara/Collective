<?php
namespace Collective;

/**
 * Returns what people have put into each blank of a sentence, as far as the person may see it: name => [people, values
 * ([text, people], the most frequent first), sum, average]. Every person counts once for each value.
 *
 *     $sentence = make('sentence', ['text' => '<p>I like {{flower}} and {{who}} and ran {{how much: km}}</p>'], ada());
 *     Action::run('fill_in', $sentence, ['said' => ['flower' => 'Roses', 'km' => '5', 'who' => '@ada']], ben());
 *     Action::run('fill_in', $sentence, ['said' => ['flower' => 'roses', 'km' => '7']], cora());
 *     $results = Sentence::results($sentence);
 *     [$results['flower']['people'], $results['flower']['values'], $results['who']['people'], $results['who']['values']]  →  [2, [['text' => 'roses', 'people' => 2]], 1, [['text' => '@ada', 'people' => 1]]]
 *     [$results['km']['sum'], $results['km']['average']]  →  [12.0, 6.0]
 */
return function (Idea $sentence, int $most = 100): array {
    [$joins, $where, $values] = (new Find(['where' => [['fills', 'is', $sentence->id]], 'states' => ['public']]))->sql();
    $from = "FROM {idea} t $joins JOIN {idea_value} g ON g.idea = t.id AND g.field = 'said' WHERE $where";
    $results = [];
    foreach (Db::all("SELECT g.text AS said, COUNT(DISTINCT t.person) AS people, SUM(g.number) AS total, COUNT(g.number) AS numbers $from GROUP BY g.text ORDER BY people DESC, g.text LIMIT 5000", $values) as $row) {
        [$name, $text] = explode('=', (string) $row['said'], 2) + ['', ''];
        // Without a name it says in which sentences a word stands, with a number it leads to an idea
        if ($name === '' || $text === '' || preg_match('/^#\d+$/D', $text)) { continue; }
        $of = &$results[$name];
        $of ??= ['people' => 0, 'values' => [], 'sum' => 0.0, 'numbers' => 0, 'average' => null];
        if (count($of['values']) < $most) { $of['values'][] = ['text' => $text, 'people' => (int) $row['people']]; }
        $of['sum'] += (float) $row['total'];
        $of['numbers'] += (int) $row['numbers'];
        unset($of);
    }
    $until = Db::isMysql() ? "LOCATE('=', g.text)" : "INSTR(g.text, '=')";
    foreach (Db::pairs("SELECT SUBSTR(g.text, 1, $until - 1) AS asked, COUNT(DISTINCT t.person) $from GROUP BY asked", $values) as $name => $people) { if (isset($results[$name])) { $results[$name]['people'] = (int) $people; } }
    foreach ($results as &$of) { $of['average'] = $of['numbers'] ? $of['sum'] / $of['numbers'] : null; }
    return $results;
};
