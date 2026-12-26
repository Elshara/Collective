<?php
namespace Collective;

/**
 * Puts a guide away: it does not appear by itself any more.
 *
 *     Action::run('put_away', null, ['guide' => 'start'], ada())->isGood()  →  true
 *     ada()->away  →  ['start']
 *     Action::run('put_away', null, ['guide' => 'nothing'], ada())->isGood()  →  false
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    $guide = Guides::find((string) ($values['guide'] ?? '')) ?? throw new Problem(t('This does not exist any more.'), '', 404);
    $outcome->was = ['away' => (array) $person->away];
    $person->keep('away', array_values(array_unique(array_merge((array) $person->away, [$guide->name]))));
    $outcome->became = ['away' => $person->away];
    $outcome->go = '/';
};
