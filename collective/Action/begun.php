<?php
namespace Collective;

/**
 * Returns what a visitor has begun, from the code under which it waits: ['action' => …, 'ideas' => […], 'values' => […]], or null if it
 * is too old or not from here.
 *
 *     $wizard = Wizard::of(Actions::get('reply'), [make('post')]);
 *     $wizard->sent = ['text' => 'Yes'];
 *     Action::begun($wizard->keep()->code)['values']  →  ['text' => 'Yes']
 *     [Action::begun('nonsense'), Action::begun(null)]  →  [null, null]
 */
return function (mixed $code): ?array {
    $kept = is_string($code) ? Wizard::kept($code) : null;
    return $kept ? ['action' => $kept['action'], 'ideas' => $kept['ideas'], 'values' => $kept['sent'] + $kept['given'], 'time' => time()] : null;
};
