<?php
/** iCalendar (RFC 5545): calendars of phones and computers subscribe to it, or take over a single event. */
return ['title' => 'Calendar', 'about' => 'For the calendar on phones and computers', 'icon' => 'calendar', 'ending' => 'ics', 'type' => 'text/calendar; charset=utf-8', 'for' => ['feed', 'thing', 'export', 'import'], 'order' => 13, 'takes' => 'Events from any calendar',
    'how' => ['In Google Calendar: “Settings”, then “Import & export”, then “Export”.', 'In Outlook or Apple Calendar: open the calendar and choose “Export” in the menu.', 'Choose the file here, or enter the address of a calendar that is shared.'], 'isFile' => true,
    'view' => ['where' => [['time', 'filled']], 'size' => 200],
    'end' => static fn (array $about): string => "END:VCALENDAR\r\n"];
