<?php /* Whoever wants to do something is reminded a day before */
$project = make('project', ['title' => 'Pond'], ada());
$step = make('step', ['title' => 'Dig', 'place' => $project->id, 'helpers' => [ben()->id, cora()->id], 'ends' => time() + 7200], ada());
make('step', ['title' => 'Later', 'place' => $project->id, 'ends' => time() + 5 * 86400], ada());
make('step', ['title' => 'Over', 'place' => $project->id, 'ends' => time() + 7200, 'done' => time()], ada());
Job::work('due', []);
$told = Db::column('SELECT person FROM {notice} WHERE type = ?', ['due']);
[count($told), array_diff([ben()->id, cora()->id], $told)]  →  [2, []]
Job::work('due', []);
(int) Db::value('SELECT COUNT(*) FROM {notice} WHERE type = ?', ['due'])  →  2
[str_starts_with(Notice::text(Notice::of(ben())[0]), 'Until '), str_ends_with(Notice::text(Notice::of(ben())[0]), ': “Dig”')]  →  [true, true]
// Nobody has been named: it is the one who has written it down
make('step', ['title' => 'Alone', 'ends' => time() + 7200], ada());
Job::work('due', []);
Db::column('SELECT person FROM {notice} WHERE type = ? AND idea = ?', ['due', Idea::written('Alone')->id]) == [ada()->id]  →  true
