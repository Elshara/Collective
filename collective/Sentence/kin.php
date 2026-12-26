<?php
namespace Collective;

/**
 * Returns what other people have made of the same sentence: [[idea, words in common, words that differ], …], those with the
 * most in common first. Every person appears once. A number alone is nothing that people have in common.
 *
 *     $sentence = make('sentence', ['text' => 'I grow {{what}} in {{where}}, {{how much: pots}}'], ada());
 *     $mine = Action::run('fill_in', $sentence, ['said' => ['what' => 'Roses', 'where' => 'Rome', 'pots' => '3']], ada())->made;
 *     Action::run('fill_in', $sentence, ['said' => ['what' => 'roses', 'where' => 'Lagos', 'pots' => '3']], ben());
 *     Action::run('fill_in', $sentence, ['said' => ['what' => 'moss']], cora());
 *     $kin = Sentence::kin($mine);
 *     array_map(static fn ($one) => [$one[0]->person === ben()->id, $one[1], $one[2]], $kin)  →  [[true, ['roses'], ['Lagos']], [false, [], ['moss']]]
 *     Sentence::kin($sentence)  →  []
 */
return function (Idea $answer, int $most = 6): array {
    $source = (int) (((array) $answer->fills)[0] ?? 0);
    $mine = array_filter((array) $answer->said, static fn ($one) => $one[1] === null);
    if (! $source || ! $mine) { return []; }
    $where = [['fills', 'is', $source], ['person', 'isnt', $answer->person]];
    $same = array_map(static fn ($name, $one) => mb_substr(mb_strtolower("$name=$one[0]"), 0, 190), array_keys($mine), $mine);
    $kin = [];
    // The newest with the same words, and the newest of all
    foreach ([[...$where, ['said', 'in', $same]], $where] as $these) {
        foreach ((new Find(['where' => $these, 'sort' => 'newest', 'states' => ['public']]))->ideas($most * 5) as $idea) {
            if ($idea->id === $answer->id) { continue; }
            $common = $other = [];
            foreach ((array) $idea->said as $name => $one) {
                if (! isset($mine[$name]) || $one[1] !== null) { continue; }
                if (mb_strtolower($one[0]) === mb_strtolower($mine[$name][0])) { $common[] = $one[0]; } else { $other[] = $one[0]; }
            }
            if (count($common) > count($kin[$idea->person][1] ?? []) || ! isset($kin[$idea->person])) { $kin[$idea->person] = [$idea, $common, $other]; }
        }
    }
    usort($kin, static fn ($a, $b) => [count($b[1]), $b[0]->published] <=> [count($a[1]), $a[0]->published]);
    return array_slice($kin, 0, $most);
};
