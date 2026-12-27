<?php /* A program reaches everything that has an address or a button, and never more than its person, or than its key was made for. */

require_once NF_APP_BASE . '/test/world.php';
extract(world());
unset($_SERVER['HTTP_AUTHORIZATION']);
Setting::set('owner', olivia()->name);
$ask = static function (string $path, string $key = '', ?array $sent = null, array $server = []): array {
    $kept = $_SERVER;
    $_GET = [];
    parse_str((string) parse_url($path, PHP_URL_QUERY), $_GET);
    $_SERVER = $server + ['REQUEST_METHOD' => $sent === null ? 'GET' : 'POST', 'CONTENT_TYPE' => 'application/json'] + ($key === '' ? [] : ['HTTP_AUTHORIZATION' => "Bearer $key"]) + $_SERVER;
    ob_start();
    try { $status = Api::serve(rawurldecode(strtok($path, '?')), $sent === null ? null : json_encode($sent)); } finally { $said = ob_get_clean(); $_SERVER = $kept; $_GET = []; }
    return ['status' => $status] + (json_decode($said, true) ?? ['text' => $said]);
};
$key = static function (Person $person, array $limits = ['can' => 'all'], int $expires = 0): string { return Pass::make($person, 'Test', $limits, $expires); };
$bad = [];
$free = static function () { Db::exec('DELETE FROM {attempt}'); Db::update('pass', ['session' => ''], ['type' => 'key']); };

// Every action is described to somebody who may do all, and answers to a program; what only the person can do is refused
$all = $key(olivia());
$api = $ask('/', $all);
$api['openapi']  →  '3.1.0'
$possible = array_keys(Command::possible(olivia()));
array_values(array_diff(array_map(fn ($name) => "/do/$name", $possible), array_keys($api['paths'])))  →  []
foreach (Actions::all() as $action) { if ($action->name === 'any' || ! $action->can('do') && ! $action->relation) { continue; } $free(); $answer = $ask("/do/$action->name", $all); if ($answer['status'] !== ($action->inPerson ? 403 : 200)) { $bad[$action->name] = $answer; } }
$bad  →  []
foreach (Actions::all() as $action) { if ($action->inPerson && $ask("/do/$action->name", $all, ['about' => $post->id])['status'] !== 403) { $bad[] = $action->name; } $free(); }
$bad  →  []

// Every list, every idea; the same ideas as on the page
foreach (Kind::used() as $kind) { $free(); $answer = $ask("/$kind->address?size=200", $key(ben())); $seen = array_values(Find::kind($kind->name, ['where' => (array) $kind->lists], ben())->ids()); $told = array_column($answer['ideas'] ?? [], 'id'); sort($seen); sort($told); if ($answer['status'] !== 200 || $seen !== $told) { $bad[$kind->address] = [$answer['status'], $seen, $told]; } }
$bad  →  []
$ideas = Find::kind(array_keys(Kind::used()), ['states' => Idea::STATES, 'answers' => true], olivia())->ideas(200);
foreach ([ada(), ben(), cora(), null] as $one) { $mine = $one ? $key($one) : ''; foreach ($ideas as $idea) { $free(); $answer = $ask("/$idea->id", $mine); $isLocked = $idea->word()->can('closed') && ($one ?? Person::guest())->sees($idea) && $idea->word()->closed($idea, $one ?? Person::guest()); if (! $isLocked && ($answer['status'] === 200) !== ($one ?? Person::guest())->sees($idea)) { $bad[] = ($one?->name ?? 'guest') . " $idea->kind $idea->id $answer[status]"; } } }
$bad  →  []

// A key for some kinds or spaces: a single idea and a list give the same answer, and nothing else is seen
$space = make('space', ['title' => 'Old roses'], ada()); $inside = make('photo', ['title' => 'Inside', 'place' => $space->id], ada()); $album = make('album', ['title' => 'Box', 'place' => $space->id], ada()); $deep = make('photo', ['title' => 'Deep', 'place' => $album->id], ada()); $outside = make('photo', ['title' => 'Outside'], ada()); $said = make('comment', ['parent' => $deep->id, 'text' => 'Yes'], ben());
$kinds = [...array_keys(Kind::used()), 'comment', 'person', 'space', 'tag'];
foreach ([['kinds' => ['photo']], ['places' => [$space->id]], ['kinds' => ['photo', 'post'], 'places' => [$space->id]], ['kinds' => ['person']]] as $limits) { foreach ([ada(), olivia()] as $one) { Pass::current(Pass::opened($key($one, $limits + ['can' => 'all']))); $listed = Find::kind($kinds, ['answers' => true, 'muted' => true], $one)->ids(5000); Pass::current(false); $before = Find::kind($kinds, ['answers' => true, 'muted' => true], $one)->ids(5000); Pass::current(Pass::opened($key($one, $limits))); foreach ($before as $id) { if (in_array($id, $listed) !== $one->sees(Idea::get($id))) { $bad[] = json_encode($limits) . ' ' . Idea::get($id)->kind . " $id"; } } Pass::current(false); if (! $listed || count($listed) >= count($before)) { $bad[] = 'not limited ' . json_encode($limits); } } }
$bad  →  []
$roses = $key(ada(), ['can' => 'all', 'places' => [$space->id]]);
array_map(fn ($idea) => $ask("/$idea->id", $roses)['status'], [$inside, $deep, $said, $space, $outside])  →  [200, 200, 200, 200, 404]
[$ask('/messages', $roses)['status'], $ask('/me', $roses)['status'], $ask('/me', $key(ada()))['status']]  →  [403, 403, 200]
[$ask('/do/tag', $roses, ['about' => $inside->id, 'add' => 'new'])['status'], $ask('/do/tag', $roses, ['about' => $outside->id, 'add' => 'new'])['status'], Idea::get($outside->id)->tags()]  →  [200, 403, []]

// It puts nothing where it may not go, neither something new nor by moving
[$ask('/do/publish', $roses, ['kind' => 'post', 'text' => 'Here', 'place' => $space->id])['ok'], $ask('/do/publish', $roses, ['kind' => 'post', 'text' => 'Anywhere'])['ok']]  →  [true, false]
[$ask('/do/move', $roses, ['about' => $inside->id, 'place' => ''])['ok'], (int) Db::value('SELECT place FROM {idea} WHERE id = ?', [$inside->id]) === $space->id]  →  [false, true]
[$ask('/do/publish', $key(ada(), ['can' => 'all', 'kinds' => ['photo']]), ['kind' => 'post', 'text' => 'No'])['message'], $ask('/do/configure', $key(olivia(), ['can' => 'all', 'kinds' => ['photo']]), ['description' => 'x'])['status']]  →  ['This key is not made for posts.', 403]

// Only read, only some actions, and never more than the person
$reader = $key(ada(), ['can' => 'read']);
[$ask('/posts', $reader)['status'], $ask('/do/like', $reader, ['about' => $outside->id])['message'], $ask('/files', $reader, [])['status']]  →  [200, 'This key may only read.', 403]
$ask('/do/configure', $key(ada()), ['description' => 'Mine'])['status']  →  403
$ask('/manage/system', $key(ada()))['status']  →  403
$ask('/settings/account', $key(ada()))['status']  →  403

// It takes back what it has done itself, but not what the person has done on the page
$some = $key(ada(), ['can' => 'some', 'actions' => ['tag']]); $free();
$step = $ask('/do/tag', $some, ['about' => $outside->id, 'add' => 'changed'])['undo']['step']; $byHand = Action::run('tag', $inside, ['add' => 'by hand'], ada())->step;
[$ask('/do/undo', $some, ['step' => $byHand])['status'], $ask('/do/undo', $some, [])['status'], $ask('/do/undo', $some, ['step' => $step])['status'], Idea::get($outside->id)->tags()]  →  [403, 403, 200, []]

// A cookie does not count here, whoever is signed in; nor does a key that was taken back, has ended, or whose person has gone
Session::impersonate('ada'); Person::current(ada());
[$ask('/me')['status'], $ask('/do/like', '', ['about' => $outside->id])['status'], $ask("/$secret->id")['status']]  →  [401, 401, 404]
$taken = $key(ada()); Pass::opened($taken)->end();
[$ask('/posts', $taken)['message'], $ask('/posts', $key(ada(), [], time() - 1))['status']]  →  ['This key has been taken back.', 401]
Rule::set('member', 'make_key', '', 'never');
$ask('/posts', $key(ada()))['status']  →  403
Rule::set('member', 'make_key', '', '');
for ($n = 0; $n < 20; $n++) { $ask('/posts', 'collective_wrong'); }
$ask('/posts', $key(ada()))['status']  →  429
$free();

// The other header, and what is no request at all
$ask('/posts', '', null, ['HTTP_X_API_KEY' => $reader])['status']  →  200
[$ask('/do/like', $key(ada()), null, ['REQUEST_METHOD' => 'OPTIONS'])['status'], $ask('/posts', $reader, ['a' => 1])['status'], $ask('/part/tools', $reader)['status'], $ask('/api', $reader)['status']]  →  [204, 405, 404, 404]

// Many at once go on in the background with the same limits
Db::exec('DELETE FROM {job}');
$many = array_map(fn ($n) => make('post', ['title' => "Post $n", 'place' => $n % 2 ? $space->id : 0], ada())->id, range(1, 130));
$answer = $ask('/do/pin', $roses, ['about' => $many]);
[$answer['later'], count($answer['refused'])]  →  [30, 50]
for ($n = 0; $n < 5 && ($row = Db::row('SELECT * FROM {job} WHERE url = \'collective:act\' ORDER BY id LIMIT 1')); $n++) { Db::exec('DELETE FROM {job} WHERE id = ?', [$row['id']]); Idea::forget(); Job::work(substr($row['url'], 11), (array) json_decode((string) $row['body'], true)); }
$pinned = array_filter(Idea::many($many), fn ($idea) => (bool) $idea->pinned);
[$n, count($pinned), array_values(array_unique(array_map(fn ($idea) => $idea->place === $space->id, $pinned))), Pass::current()]  →  [1, 65, [true], null]

// A closed network answers nobody without a key, whatever is asked, and members as always
Setting::set('privacy', 'members');
$free();
foreach (['/', '/posts', "/$post->id", $post->url(), '/' . ada()->id, '/@ada', "/$post->id?as=markdown", '/do/like', '/files', '/search?words=a', '/feed'] as $path) { if (($answer = $ask($path))['status'] !== 401 || isset($answer['idea']) || isset($answer['openapi'])) { $bad[] = $path; } }
$bad  →  []
[$ask("/$post->id", $key(ben()))['status'], $ask('/posts', $key(ben()))['status']]  →  [200, 200]
Setting::set('privacy', 'everyone');
$ask("/$post->id")['status']  →  200

// Whether something exists that somebody may not see cannot be found out, neither by its title nor by its number
$diary = make('post', ['title' => 'A diary of my own', 'audience' => 'me'], ada());
$bens = $key(ben());
$says = static fn (mixed $about) => str_replace([$diary->url(), (string) $diary->id, 'A diary of my own'], ['/posts/99999', '99999', 'No such title'], json_encode($ask('/do/like', $bens, ['about' => $about]), JSON_UNESCAPED_SLASHES));
[$says('A diary of my own') === $says('No such title'), $says($diary->id) === $says(99999), $says($diary->url()) === $says('/posts/99999')]  →  [true, true, true]
