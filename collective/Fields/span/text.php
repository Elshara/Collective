<?php
namespace Collective;

/**
 * Writes when something starts and ends.
 *
 *     (new Field('time', ['type' => 'span']))->text(['from' => 90000, 'to' => 93600])  →  '1970-01-02 01:00 – 1970-01-02 02:00'
 */
return function (Field $field, mixed $value): string {
    return empty($value['from']) ? '' : Time::date($value['from'], 'Y-m-d H:i') . (empty($value['to']) ? '' : ' – ' . Time::date($value['to'], 'Y-m-d H:i'));
};
