<?php
namespace Collective;

/**
 * Lets somebody in who has entered the password before, and now a code.
 *
 *     $secret = Second::secret(); ada()->second = Secret::seal($secret); ada()->save();
 *     parse_str(parse_url(Account::key('second step', 'ada', '/x', 600, '/photos'), PHP_URL_QUERY), $query);
 *     Action::run('enter_code', null, ['key' => $query['key'], 'code' => '000000'])->isGood()  →  false
 *     Action::run('enter_code', null, ['key' => $query['key'], 'code' => Second::code($secret, time())])->go  →  '/photos'
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    $found = Account::opened('second step', (string) ($values['key'] ?? '')) ?? throw new Problem(t('That took too long. Please sign in again.'), '', 410);
    $person = Person::of($found['subject']);
    if (! Second::fits($person, (string) $values['code'])) { throw new Problem(t('This code is not right.'), 'code'); }
    Tokens::delete((string) $values['key']);
    if (! empty($values['trust'])) { Second::trust($person); }
    Session::start($person->name);
    Person::current(false);
    [$go, $begun] = explode("\n", $found['data'], 2) + ['', ''];
    $outcome->go = Page::back($go);
    Action::resume(Action::begun($begun), $person, $outcome);
};
