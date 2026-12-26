<?php /* An event that repeats every week */
$from = time() - 86400; $event = make('event', ['repeats' => 'weekly', 'time' => ['from' => $from, 'to' => $from + 3600]], ada()); Link::add(ben()->id, 'attends', $event->id, 'yes');
Job::work('repeat', []);
Thing::forget(); $event = Thing::get($event->id);
[$event->time['from'], $event->ends, Link::exists(ben()->id, 'attends', $event->id)]  →  [$from + 7 * 86400, $from + 7 * 86400 + 3600, false]
$event->held[0]['from']  →  $from
$once = make('event', ['time' => ['from' => $from, 'to' => $from + 60]], ada()); Job::work('repeat', []);
Thing::get($once->id)->time['from']  →  $from
