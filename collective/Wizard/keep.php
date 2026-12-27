<?php
namespace Collective;

/**
 * Keeps what has been answered so far, before the next question comes: thirty days for members, one day for guests.
 *
 *     $wizard = Wizard::of(Actions::get('report'))->keep();
 *     strlen($wizard->code) > 20  →  true
 *     Wizard::of(Actions::get('report'), [], ['walk' => $wizard->code])->code === $wizard->code  →  true
 */
return function (Wizard $wizard): Wizard {
    $person = Person::current();
    $row = ['data' => json_encode(['action' => $wizard->action->name, 'ideas' => array_map(static fn ($idea) => $idea->id, $wizard->ideas), 'given' => $wizard->given, 'sent' => $wizard->sent], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
        'used' => time(), 'expires' => time() + ($person->id ? Wizard::LONG : Wizard::SHORT)];
    if ($wizard->code !== '') { Db::update('pass', $row, ['code' => $wizard->code, 'type' => 'walk']); return $wizard; }
    if (! $person->id) {
        if (Session::tooMany('walk', Request::address(), 60, 3600)) { throw new Problem(t('That was very often. Please wait a little.'), '', 429); }
        Session::recordAttempt('walk', Request::address());
    }
    $wizard->code = Crypto::token(24);
    Db::insert('pass', ['person' => $person->id, 'type' => 'walk', 'code' => $wizard->code, 'session' => '', 'title' => mb_substr($wizard->title(), 0, 100), 'created' => time()] + $row);
    return $wizard;
};
