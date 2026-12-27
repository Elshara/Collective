<?php
namespace Collective;

/**
 * Checks the beginning and the end.
 *
 *     $field = new Field('time', ['type' => 'span']);
 *     $field->read(['from' => '1970-01-02T01:00', 'to' => '1970-01-02T02:00'])  →  ['from' => 90000, 'to' => 93600]
 *     $field->read(['from' => '1970-01-02T01:00', 'to' => '', 'whole' => '1'])  →  ['from' => 86400, 'to' => 172799, 'whole' => true]
 *     $field->read('1970-01-02 – 1970-01-03')  →  ['from' => 86400, 'to' => 259199, 'whole' => true]
 *     $field->read(['from' => '', 'to' => ''])  →  null
 *     $field->read('1970-01-02 01:00 – 02:00')  →  ['from' => 90000, 'to' => 93600]
 *     $field->read('1970-01-02 20:00 – 2 am')  →  ['from' => 158400, 'to' => 180000]
 *     $field->read(['from' => '1970-01-03T01:00', 'to' => '1970-01-02T01:00'])  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): ?array {
    if (is_string($sent)) {
        $sent = array_combine(['from', 'to'], array_pad(preg_split('/\s+(?:–|-|to|\/)\s+/u', trim($sent), 2), 2, ''));
        if (! preg_grep('/^(\d{4}-\d\d-\d\d)?$/D', $sent, PREG_GREP_INVERT) && $sent['from'] !== '') { $sent['whole'] = true; } // days without a time
    }
    $read = Fields::get('moment')->part('read');
    $from = $read($field, $sent['from'] ?? '');
    // An end that is only a time belongs to the same day, or to the night after it
    $isTime = $from !== null && is_string($sent['to'] ?? null) && preg_match('/^\d{1,2}(?::\d\d)?\s*(?:[ap]m)?$/iD', trim($sent['to']));
    $to = $read($field, $isTime ? Time::date($from, 'Y-m-d') . ' ' . $sent['to'] : $sent['to'] ?? '');
    if ($isTime && $to !== null && $to < $from) { $to = Time::read(Time::date($to + 86400, 'Y-m-d H:i')); }
    if ($from === null) {
        if ($to !== null) { throw new Problem(t('When does it start?'), $field->name); }
        return null;
    }
    if (! empty($sent['whole'])) {
        $from = Time::read(Time::date($from, 'Y-m-d') . ' 00:00');
        $to = Time::read(Time::date($to ?? $from, 'Y-m-d') . ' 23:59:59');
    }
    if ($to !== null && $to < $from) { throw new Problem(t('It cannot end before it starts.'), $field->name); }
    return ['from' => $from] + ($to ? ['to' => $to] : []) + (empty($sent['whole']) ? [] : ['whole' => true]);
};
