<?php
namespace Collective;

/**
 * Returns how many people have filled in a sentence, or have put a certain word into one of its blanks ("flower=roses"), as
 * far as the person who asks may see it.
 *
 *     $sentence = make('sentence', ['text' => 'I like {{flower}}'], ada());
 *     Action::run('fill_in', $sentence, ['said' => ['flower' => 'Roses']], ben());
 *     Action::run('fill_in', $sentence, ['said' => ['flower' => 'tulips']], ben());
 *     Action::run('fill_in', $sentence, ['said' => ['flower' => 'roses'], 'audience' => 'members'], cora());
 *     Person::current(ada());
 *     [Sentence::people($sentence), Sentence::people($sentence, 'flower=roses'), Sentence::people($sentence, 'flower=moss')]  →  [2, 2, 0]
 *     Person::current(Person::guest());
 *     Sentence::people($sentence)  →  1
 */
return function (Idea $sentence, string $said = ''): int {
    $where = [['fills', 'is', $sentence->id]];
    if ($said !== '') { $where[] = ['said', 'is', $said]; }
    [$joins, $sql, $values] = (new Find(['where' => $where, 'states' => ['public']]))->sql();
    return (int) Db::value("SELECT COUNT(DISTINCT t.person) FROM {idea} t $joins WHERE $sql", $values);
};
