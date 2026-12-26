<?php
namespace Collective;

/**
 * Counts a vote. Whoever votes again changes the vote.
 *
 *     $poll = make('poll', ['title' => 'Colour?', 'options' => ['Red', 'Blue']], ada());
 *     Action::run('vote', $poll, ['choice' => '1'], ben()); Action::run('vote', $poll, ['choice' => '2'], ben()); Action::run('vote', $poll, ['choice' => '2'], cora());
 *     $poll->votes()  →  [1 => 0, 2 => 2]
 *     Action::run('vote', $poll, ['choice' => '7'], ben())->isGood()  →  false
 */
return function (Thing $thing, array $values, Person $person): void {
    $chosen = array_values(array_filter((array) ($values['choice'] ?? [])));
    if (($values['other'] ?? '') !== '' && $thing->own) {
        $options = (array) $thing->options;
        $n = array_search($values['other'], $options, true);
        if ($n === false) { $options[] = $values['other']; $n = count($options) - 1; $thing->options = $options; $thing->save(); }
        $chosen = $thing->many ? array_merge($chosen, [$n + 1]) : [$n + 1];
    }
    if (! $chosen) { throw new Problem(t('Please choose an answer.'), 'choice'); }
    Link::add($person->id, 'voted', $thing->id, implode(',', $chosen));
    $thing->liven();
};
