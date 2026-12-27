<?php
namespace Collective;

/**
 * Returns what has been answered so far under a code, or null if it is not there any more, or belongs to somebody else.
 *
 *     $wizard = Wizard::of(Actions::get('report'), [], ['why' => 'spam'])->keep();
 *     Wizard::kept($wizard->code)['given']  →  ['why' => 'spam']
 *     Wizard::kept('something')  →  null
 */
return function (string $code): ?array {
    if (! preg_match('/^[\w-]{20,64}$/D', $code)) { return null; }
    $row = Db::row('SELECT * FROM {pass} WHERE code = ? AND type = \'walk\'', [$code]);
    // What a guest has begun belongs to whoever knows its code, also after signing in
    if (! $row || (int) $row['expires'] < time() || ! in_array((int) $row['person'], [0, Person::current()->id], true)) { return null; }
    $kept = json_decode((string) $row['data'], true);
    return is_array($kept) && Actions::exists((string) ($kept['action'] ?? '')) ? $kept + ['ideas' => [], 'given' => [], 'sent' => []] : null;
};
