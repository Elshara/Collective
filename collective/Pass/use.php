<?php
namespace Collective;

/**
 * Notes that a key is used, and refuses it for a while if that happens too often. Returns how many times are left.
 *
 *     $pass = Pass::opened(Pass::make(ada(), 'Busy'));
 *     [$pass->use(), $pass->use()]  →  [299, 298]
 *     Pass::of(ada())[0]->used > 0  →  true
 *     for ($n = 0; $n < 298; $n++) { $pass->use(); }
 *     $pass->use()  →  throws
 */
return function (Pass $pass): int {
    $now = time();
    // "session" has no other use here: since when it is counted, and how often it was
    [$since, $count] = array_map('intval', explode(' ', Db::value('SELECT session FROM {pass} WHERE id = ?', [$pass->id]) . ' 0 0'));
    if ($since <= $now - Pass::WITHIN) { [$since, $count] = [$now, 0]; }
    if ($count >= Pass::MOST) { throw new Problem(t('This key has been used very often. Please wait {n} seconds.', ['n' => $since + Pass::WITHIN - $now]), '', 429); }
    Db::update('pass', ['session' => $since . ' ' . ++$count, 'used' => $now], ['id' => $pass->id]);
    return Pass::MOST - $count;
};
