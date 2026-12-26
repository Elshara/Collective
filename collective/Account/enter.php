<?php
namespace Collective;

/**
 * Lets somebody in whose account has been checked, unless the person has been suspended, or still has to enter a code
 * from the phone. What somebody has begun before ($begun) is done then.
 *
 *     $eve = Account::make(['email' => 'eve@example.com', 'password' => 'violets and roses', 'title' => 'Eve']); $eve->state = 'hidden'; $eve->why = 'Advertising'; $eve->save();
 *     Account::enter(Account::find('eve'), new Outcome(Actions::get('sign_in')))  →  throws
 *     $eve->until = time() - 5; $eve->save();
 *     Account::enter(Account::find('eve'), new Outcome(Actions::get('sign_in')));
 *     Idea::get($eve->id)->state  →  'public'
 */
return function (array $account, Outcome $outcome, string $go = '', string $begun = ''): Person {
    $person = Person::of($account['screen_name']);
    if ($person->state === 'hidden' && $person->until && $person->until < time()) { $person->state = 'public'; $person->until = $person->why = null; $person->save(); }
    if ($person->state === 'hidden') { throw new Problem(($person->until ? t('You cannot sign in until {date}.', ['date' => Time::date((int) $person->until)]) : t('You cannot sign in any more.')) . ($person->why ? ' ' . t('Reason: {why}', ['why' => (string) $person->why]) : ''), '', 403); }
    if ($person->state === 'deleted') { throw new Problem(t('This account has been deleted.'), '', 403); }
    $secret = $person->second;
    if ($secret && ! Second::known($person)) {
        $outcome->go = Account::key('second step', $person->name, '/sign-in/code', 600, "$go\n$begun");
        $outcome->message = t('Please enter the code from your phone.');
        return $person;
    }
    Session::start($person->name);
    Person::current(false);
    $outcome->go = Page::back($go);
    $outcome->message = t('Welcome, {name}.', ['name' => $person->title]);
    Action::resume(Action::begun($begun), $person, $outcome);
    return $person;
};
