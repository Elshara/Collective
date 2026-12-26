<?php
namespace Collective;

/**
 * Reads whether something is done, and since when. Whoever only says "yes" means now; what was done before keeps its time.
 *
 *     $field = new Field('done', ['type' => 'done']);
 *     [$field->read('1', 3600), $field->read('1') > 3600, $field->read('yes') > 3600, $field->read(1800000000)]  →  [3600, true, true, 1800000000]
 *     [$field->read(''), $field->read('no', 3600), $field->read(false, 3600), $field->read(null)]  →  [null, null, null, null]
 *     $field->read('2027-01-15T08:00:00Z')  →  1800000000
 */
return function (Field $field, mixed $sent, mixed $before = null): ?int {
    if (! Fields::get('yes')->read($field, $sent)) { return null; }
    $time = is_int($sent) ? $sent : (is_string($sent) && strlen(trim($sent)) > 5 ? Time::read(trim($sent)) : null);
    return $time > 1 ? $time : ((int) $before ?: time());
};
