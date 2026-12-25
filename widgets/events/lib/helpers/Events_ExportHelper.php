<?php

/**
 * Writes events as iCalendar files (RFC 5545), which all calendars on phones and computers can read.
 */
class Events_ExportHelper {

    /**
     * Returns the file for one event.
     *
     * @param $event XN_Content|W_Content  the Event
     * @return string  the contents of the file
     */
    public static function calendar($event) {
        $url = xg_absolute_url(W_Cache::getWidget('events')->buildUrl('event', 'show', array('id' => $event->id)));
        $start = Events_EventHelper::dateToTs($event->my->startDate);
        $end = Events_EventHelper::dateToTs($event->my->endDate);
        if ($event->my->hideEndDate || $end <= $start) { $end = $start + 3600; } // Outlook does not show events without a duration [Jon Aquino 2008-04-08]
        $organizer = $event->contributorName == $event->my->organizedBy ? xg_username($event->contributorName) : $event->my->organizedBy;
        $description = array(self::plainText($event->description), $event->my->website, $organizer ? xg_text('ORGANIZED_BY') . ': ' . $organizer : '', xg_text('FOR_MORE_VISIT_URL', $url));
        $place = array($event->my->location, $event->my->street, $event->my->city);
        $lines = array(
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Collective//Events//EN',
            'BEGIN:VEVENT',
            'UID:event-' . Collective_Content::toNumber($event->id) . '@' . preg_replace('/:\d+$/', '', Collective_Request::host()),
            'DTSTAMP:' . self::time(time()),
            'LAST-MODIFIED:' . self::time(strtotime($event->updatedDate)),
            'DTSTART:' . self::time($start),
            'DTEND:' . self::time($end),
            'SUMMARY:' . self::text($event->title),
            'DESCRIPTION:' . self::text(implode("\n\n", array_filter($description, 'strlen'))),
            'LOCATION:' . self::text(implode(', ', array_filter($place, 'strlen'))),
            'CATEGORIES:' . implode(',', array_map(array(__CLASS__, 'text'), Events_EventHelper::typeToList($event->my->eventType))),
            'URL:' . $url,
        );
        if ($event->my->contactInfo) { $lines[] = 'CONTACT:' . self::text($event->my->contactInfo); }
        if ($event->my->privacy == Event::INVITED) { $lines[] = 'CLASS:PRIVATE'; }
        array_push($lines, 'END:VEVENT', 'END:VCALENDAR');
        return implode('', array_map(array(__CLASS__, 'line'), $lines));
    }

    /** Returns the text of an HTML description; paragraphs stay apart. */
    private static function plainText($html) {
        $paragraphs = preg_split('@<br\b[^>]*>|</(?:p|div|li|h\d|tr|blockquote)>|\n@i', (string) $html);
        return trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", array_map(array('Collective_Text', 'fromHtml'), $paragraphs))));
    }

    private static function time($timestamp) {
        return gmdate('Ymd\THis\Z', (int) $timestamp);
    }

    private static function text($text) {
        return strtr((string) $text, array('\\' => '\\\\', ';' => '\;', ',' => '\,', "\r" => '', "\n" => '\n'));
    }

    /** Returns a line of the file. Lines may have 75 bytes; longer ones go on after a space, but never within a character. */
    private static function line($line) {
        $result = '';
        for ($length = 75; strlen($line) > $length; $length = 74) {
            $part = mb_strcut($line, 0, $length, 'UTF-8');
            $result .= $part . "\r\n ";
            $line = substr($line, strlen($part));
        }
        return $result . $line . "\r\n";
    }
}
