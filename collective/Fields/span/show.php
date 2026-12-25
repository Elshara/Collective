<?php
namespace Collective;

/**
 * Shows when something starts and ends.
 *
 *     Text::plain((new Field('time', ['type' => 'span']))->show(['from' => 90000, 'to' => 93600]))  →  '2 January 1970, 01:00 – 02:00'
 *     Text::plain((new Field('time', ['type' => 'span']))->show(['from' => 86400, 'to' => 172799, 'whole' => true]))  →  '2 January 1970'
 */
return function (Field $field, mixed $value, ?Thing $thing = null): Html {
    if (empty($value['from'])) { return Html::raw(''); }
    $format = empty($value['whole']) ? t('j F Y, H:i') : t('j F Y');
    $from = Html::time(['datetime' => Time::iso($value['from'])], Time::date($value['from'], $format));
    if (empty($value['to'])) { return $from; }
    $isSameDay = Time::date($value['from'], 'Y-m-d') === Time::date($value['to'], 'Y-m-d');
    if ($isSameDay && ! empty($value['whole'])) { return $from; }
    return Html::join([$from, ' – ', Html::time(['datetime' => Time::iso($value['to'])], Time::date($value['to'], $isSameDay ? t('H:i') : $format))]);
};
