<?php
namespace Collective;

/**
 * Writes when something starts and ends.
 *
 *     $field = new Field('time', ['type' => 'span']);
 *     $field->text(['from' => 90000, 'to' => 93600])  →  '1970-01-02 01:00 – 1970-01-02 02:00'
 *     [$field->text(['from' => 86400, 'to' => 172799, 'whole' => true]), $field->text(['from' => 86400, 'to' => 259199, 'whole' => true])]  →  ['1970-01-02', '1970-01-02 – 1970-01-03']
 */
return function (Field $field, mixed $value): string {
    if (empty($value['from'])) { return ''; }
    $form = ! empty($value['whole']) ? 'Y-m-d' : ($value['from'] % 60 || ($value['to'] ?? 0) % 60 ? 'Y-m-d H:i:s' : 'Y-m-d H:i');
    $from = Time::date($value['from'], $form);
    $to = empty($value['to']) ? '' : Time::date($value['to'], $form);
    return $from . ($to === '' || $to === $from ? '' : " – $to");
};
