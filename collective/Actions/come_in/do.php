<?php
namespace Collective;

/**
 * Lets somebody in who has an address that works once: after the network has been set up, or when it has moved to https.
 *
 *     ada(); parse_str(parse_url(Account::key('come in', 'ada', '/sign-in/link', 600, '/photos'), PHP_URL_QUERY), $query);
 *     $outcome = Action::run('come_in', null, ['key' => $query['key']]);
 *     [$outcome->isGood(), $outcome->go]  →  [true, '/photos']
 *     Person::current(false);
 *     Action::run('come_in', null, ['key' => $query['key']])->isGood()  →  false
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    $found = Account::opened('come in', (string) ($values['key'] ?? ''), true) ?? throw new Problem(t('This address does not work any more. Please sign in.'), '', 410);
    Account::enter(Account::find($found['subject']), $outcome, (string) $found['data']);
};
