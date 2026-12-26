<?php
namespace Collective;

/**
 * Shows how much has been collected.
 *
 *     $goal = make('goal', ['goal' => ['amount' => '200.00', 'currency' => 'EUR'], 'raised' => ['amount' => '50.00', 'currency' => 'EUR']]);
 *     str_contains($goal->word()->inside($goal), '<progress max="100" value="25"')  →  true
 */
return function (Thing $goal, bool $isWhole = false): Html {
    if (! is_array($goal->goal)) { return Html::raw(''); }
    $raised = is_array($goal->raised) ? $goal->raised : ['amount' => '0', 'currency' => $goal->goal['currency']];
    $part = (float) $goal->goal['amount'] > 0 ? (int) min(100, floor(100 * (float) $raised['amount'] / (float) $goal->goal['amount'])) : 0;
    $people = Link::sources($goal->id, 'supports', 500);
    return Html::div(['class' => 'goal'], Html::p(Html::b(Money::text($raised['amount'], $raised['currency'])), ' ', Html::span(t('of {goal}', ['goal' => Money::text($goal->goal['amount'], $goal->goal['currency'])]), ['class' => 'muted'])),
        Html::progress("$part %", ['max' => 100, 'value' => $part, 'aria-label' => t('Collected so far')]), $people ? Thing::faces($people, Text::count(count($people), 'One person has given something', '{n} people have given something')) : null);
};
