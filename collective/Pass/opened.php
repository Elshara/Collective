<?php
namespace Collective;

/**
 * Returns what belongs to a key that a program has sent. A wrong one is refused with the reason, and whoever tries many has to
 * wait, as with passwords.
 *
 *     $key = Pass::make(ada(), 'Weather station');
 *     Pass::opened($key)->title  →  'Weather station'
 *     Pass::opened('collective_something')  →  throws
 *     Pass::opened(Pass::make(ada(), 'Old', [], time() - 5))  →  throws
 *     $pass = Pass::opened($key); $pass->end();
 *     Pass::opened($key)  →  throws
 *     $gone = Pass::make(ben(), 'Phone'); ben()->state = 'hidden'; ben()->save();
 *     Pass::opened($gone)  →  throws
 */
return function (string $key): Pass {
    $address = Request::address();
    if (Session::tooMany('key', $address, 20, 900)) { throw new Problem(t('There were too many attempts. Please try again in 15 minutes.'), '', 429); }
    $row = Db::row('SELECT * FROM {pass} WHERE code = ? AND type = \'key\'', [hash('sha256', $key)]);
    if (! $row) { Session::recordAttempt('key', $address); throw new Problem(t('This key is not right.'), '', 401); }
    $pass = new Pass($row);
    if ($pass->isTaken) { throw new Problem(t('This key has been taken back.'), '', 401); }
    if (! $pass->works()) { throw new Problem(t('The time of this key is over since {time}.', ['time' => Time::date($pass->expires)]), '', 401); }
    // Whoever may not make keys any more cannot use those made before either
    $person = Idea::get($pass->person);
    if (! $person instanceof Person || $person->state !== 'public' || ! $person->may('make_key')) { throw new Problem(t('The person to whom this key belongs may not use it any more.'), '', 403); }
    return $pass;
};
