<?php
namespace Collective;

/**
 * Makes a key for a program. It is shown once, on the page to which this leads.
 *
 *     $eve = Account::make(['email' => 'eve@example.com', 'password' => 'violets and roses', 'title' => 'Eve']);
 *     $make = fn ($more) => Action::run('make_key', null, $more + ['title' => 'Phone', 'password' => 'violets and roses'], $eve);
 *     $make(['password' => 'wrong'])->isGood()  →  false
 *     $make(['can' => 'some'])->problems  →  ['actions' => 'Please choose what it may do.']
 *     $make(['until' => '2001-01-01'])->problems  →  ['until' => 'This day is over.']
 *     str_starts_with($make(['can' => 'some', 'actions' => ['like']])->go, '/settings/keys?new=')  →  true
 *     [Pass::of($eve)[0]->can, Pass::of($eve)[0]->actions, count(Pass::of($eve))]  →  ['some', ['like'], 1]
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    $can = (string) $values['can'];
    if ($can === 'some' && empty($values['actions'])) { throw new Problem(t('Please choose what it may do.'), 'actions'); }
    $until = empty($values['until']) ? 0 : (new \DateTimeImmutable($values['until'] . ' 23:59:59', Time::zone()))->getTimestamp();
    if ($until && $until < time()) { throw new Problem(t('This day is over.'), 'until'); }
    Account::prove($person, (string) $values['password']);
    $key = Pass::make($person, (string) $values['title'], ['can' => $can, 'actions' => $can === 'some' ? $values['actions'] : [], 'kinds' => (array) ($values['kinds'] ?? []), 'places' => (array) ($values['places'] ?? [])], $until);
    Account::letter((string) ($person->account()['email'] ?? ''), t('A new key for a program'), [t('Somebody has just made the key “{title}” for your account. If it was not you, please take it back at once and change your password.', ['title' => (string) $values['title']])], t('My keys'), Request::origin() . '/settings/keys');
    // The address holds the key sealed; the page opens it once, and only for this person
    $outcome->go = '/settings/keys?new=' . rawurlencode(Secret::seal($key));
};
