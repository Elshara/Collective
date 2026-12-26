<?php /* Reminders before an event */
$event = make('event', ['title' => 'Open day', 'time' => ['from' => time() + 7200]], ada()); Link::add(ben()->id, 'attends', $event->id, 'yes'); Link::add(cora()->id, 'attends', $event->id, 'no');
Job::work('soon', []);
Db::column('SELECT person FROM {notice} WHERE type = ? ORDER BY person', ['soon']) == [ada()->id, ben()->id]  →  true
Job::work('soon', []);
(int) Db::value('SELECT COUNT(*) FROM {notice} WHERE type = ?', ['soon'])  →  2
Job::work('soon', ['now' => $event->time['from'] - 1800]);
(int) Db::value('SELECT COUNT(*) FROM {notice} WHERE type = ?', ['soon'])  →  4
str_starts_with(Notice::text(Notice::of(ben())[0]), 'Soon: “Open day”, ')  →  true
