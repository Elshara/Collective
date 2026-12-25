<?php
namespace Collective;

/**
 * Writes a date with the names of days and months in the current language. The format is that of PHP's date().
 *
 *     Time::date(0, 'j F Y, H:i')  →  '1 January 1970, 00:00'
 *     Time::date(86400, 'D, j M')  →  'Fri, 2 Jan'
 */
return function (int $time, ?string $format = null): string {
    $date = (new \DateTimeImmutable("@$time"))->setTimezone(Time::zone());
    $text = '';
    foreach (preg_split('/(\\\\.|.)/su', $format ?? t('j F Y, H:i'), -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) as $letter) {
        $part = $date->format($letter);
        $text .= in_array($letter, ['l', 'D', 'F', 'M'], true) ? t($part) : $part;
    }
    return $text;
};
