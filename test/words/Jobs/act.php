<?php /* An action with many ideas goes on in the background, a hundred at a time, and can be taken back as a whole, at any moment. */

$posts = [];
foreach (range(1, 230) as $n) { $posts[] = make('post', ['title' => "Post $n"], ada())->id; }
$tagged = static fn (): int => count(array_filter($posts, static fn ($id) => (array) Idea::get($id)->tags === ['garden']));
// What waits is done as if in another request, one job after the other
$work = static function (int $most = 10): int {
    for ($n = 0; $n < $most && ($row = Db::row('SELECT * FROM {job} WHERE url IN (\'collective:act\', \'collective:undo\') ORDER BY id LIMIT 1')); $n++) { Db::exec('DELETE FROM {job} WHERE id = ?', [$row['id']]); Idea::forget(); Job::work(substr($row['url'], 11), json_decode($row['body'], true)); }
    return $n;
};
Db::exec('DELETE FROM {job}');

$outcome = Action::run('tag', $posts, ['add' => 'garden'], cora());
[count($outcome->done), $outcome->later, $tagged(), $outcome->message]  →  [100, 130, 100, 'Tagged: 100 ideas. 130 more follow in the background.']
[$work(1), $tagged(), $work(), $tagged()]  →  [1, 200, 1, 230]
Notice::text(Notice::of(cora())[0])  →  'Finished: Tag (230)'

// Afterwards, all of it can be taken back: the last hundred at once, the rest in the background
$outcome = Action::run('undo', null, ['step' => $outcome->step], cora());
[count($outcome->done), $outcome->later, $tagged()]  →  [100, 130, 130]
[$outcome->message, $work(), $tagged()]  →  ['Taken back: 100 ideas. 130 more follow in the background.', 2, 0]

// Whoever takes it back while it is still going on stops it
$outcome = Action::run('tag', $posts, ['add' => 'garden'], cora());
[$work(1), $tagged()]  →  [1, 200]
$outcome = Action::run('undo', null, ['step' => $outcome->step], cora());
[$work(), $tagged(), count(Notice::of(cora()))]  →  [2, 0, 1]

// Only whoever has done it can take it back as a whole
$outcome = Action::run('tag', [$posts[0], $posts[1]], ['add' => 'garden'], cora());
Action::run('undo', null, ['step' => $outcome->step], olivia())->isGood()  →  false
$tagged()  →  2
