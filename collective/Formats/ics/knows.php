<?php
namespace Collective;

/**
 * Returns whether this is a calendar.
 *
 *     $knows = Formats::get('ics')->part('knows');
 *     [$knows(file_called("BEGIN:VCALENDAR\r\nVERSION:2.0\r\n", 'x.ics')), $knows(archive(['me/one.ics' => '', 'me/two.ics' => ''])), $knows(file_called('BEGIN:VCARD', 'x.vcf'))]  →  [true, true, false]
 */
return function (Archive $files): bool {
    if (count($files->names()) !== 1) { return $files->has('/\.ics$/i'); }
    foreach ($files->parts($files->names()[0]) as $part) { return str_contains(substr($part, 0, 200), 'BEGIN:VCALENDAR'); }
    return false;
};
