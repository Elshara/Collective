<?php
/** iCalendar (RFC 5545): calendars of phones and computers subscribe to it, or take over a single event. */
return ['title' => 'Calendar', 'about' => 'For the calendar on phones and computers', 'icon' => 'calendar', 'ending' => 'ics', 'type' => 'text/calendar; charset=utf-8', 'for' => ['feed', 'thing', 'export'], 'order' => 13, 'isFile' => true,
    'view' => ['where' => [['time', 'filled']], 'size' => 200],
    'end' => static fn (array $about): string => "END:VCALENDAR\r\n"];
