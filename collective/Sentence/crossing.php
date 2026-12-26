<?php
namespace Collective;

/**
 * Returns the sentences in which a word (or an idea) stands: [[sentence, "flower=roses", number of people], …], the most
 * used first, as far as the person who asks may see it. So "roses" leads from what Ada grows to what Ben would like to
 * learn.
 *
 *     $grow = make('sentence', ['text' => 'I grow {{what}}'], ada());
 *     $learn = make('sentence', ['text' => 'I want to learn about {{what}} from {{who}}'], ben());
 *     Action::run('fill_in', $grow, ['said' => ['what' => 'Roses']], ben()); Action::run('fill_in', $grow, ['said' => ['what' => 'roses']], cora());
 *     Action::run('fill_in', $learn, ['said' => ['what' => 'roses', 'who' => '@ada']], cora());
 *     array_map(static fn ($one) => [$one[0]->id, $one[1], $one[2]], Sentence::crossing('roses'))  →  [[$grow->id, 'what=roses', 2], [$learn->id, 'what=roses', 1]]
 *     Sentence::crossing(ada())[0][0]->id  →  $learn->id
 *     Sentence::crossing('daisies')  →  []
 */
return function (Idea|string $word, int $most = 10): array {
    $said = '=' . ($word instanceof Idea ? "#$word->id" : mb_substr(mb_strtolower($word), 0, 180));
    [$joins, $where, $values] = (new Find(['where' => [['said', 'is', $said]], 'states' => ['public']]))->sql();
    $rows = Db::all("SELECT f.text AS sentence, n.text AS said, COUNT(DISTINCT t.person) AS people FROM {idea} t $joins JOIN {idea_value} f ON f.idea = t.id AND f.field = 'fills' AND f.position = 0
        JOIN {idea_value} n ON n.idea = t.id AND n.field = 'said' AND n.text LIKE ? AND n.text <> ? WHERE $where GROUP BY f.text, n.text ORDER BY people DESC, f.text DESC LIMIT " . ($most * 2), ['%' . Db::like($said), $said, ...$values]);
    $found = [];
    foreach ($rows as $row) {
        $sentence = Idea::get((int) $row['sentence']);
        if ($sentence && $sentence->state === 'public' && Person::current()->sees($sentence) && count($found) < $most) { $found[] = [$sentence, (string) $row['said'], (int) $row['people']]; }
    }
    return $found;
};
