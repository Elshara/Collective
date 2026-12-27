<?php /* A network that begins with nothing: every page works for everybody, nothing ready-made is offered to those who cannot take it, and it can be built from there, step by step. */

require_once NF_APP_BASE . '/test/visit.php';
clear(); Idea::forget();
Setting::set('owner', olivia()->name);
$people = [olivia(), ada(), Person::guest()];
Kind::blank();
array_keys(Kind::used())  →  []
$bad = [];
$see = static function (array $paths, string $when) use (&$bad, $people): void {
    foreach ($people as $one) { foreach ($paths as $path) { try { [$status] = visit($path, $one); if ($status >= 500) { $bad[] = "$when: $path as $one->name: $status"; } } catch (\Throwable $error) { $bad[] = "$when: $path as $one->name: " . $error->getMessage(); } } }
};
$paths = ['/', '/?tab=new', '/?tab=you', '/?tab=following', '/me?tab=saved', '/me?tab=todo', '/me?tab=built', '/feed', '/sitemap.xml', '/search?words=a', '/view?part=1', '/add?part=1', '/mine?part=1', '/customize?part=1', '/say?words=Picnic+tomorrow', '/do/publish?kind=post', '/posts', '/@ada'];
foreach (Pages::all() as $page) { if (! $page->inner && ! $page->isData && ! $page->at && ! in_array($page->name, ['any', 'home'], true)) { $paths[] = '/' . strtr($page->name, '_', '/'); } }
$see($paths, 'empty');
$bad  →  []
count($paths) > 60  →  true

// Nothing ready-made is offered to anybody. Whoever may take it finds it under "Customize", or asks for it by its name
[str_contains(visit('/add', olivia())[1], 'value="event"'), str_contains(visit('/add', ada())[1], 'value="event"'), visit('/events', olivia())[0]]  →  [false, false, 404]
[str_contains(visit('/customize', olivia())[1], '/manage/kinds'), str_contains(visit('/customize', ada())[1], '/manage/kinds')]  →  [true, false]
$names = static function (string $words, Person $person): array { Person::current($person); return array_values(array_filter(array_map(static fn ($one) => $one['sends']['kind'] ?? null, Talk::offers($words)))); };
[$names('Picnic tomorrow 14:00', olivia()), $names('Event: Picnic tomorrow 14:00', olivia()), $names('Event: Picnic tomorrow 14:00', ada())]  →  [[], ['event'], []]
$say = static fn (array $values, Person $person) => Action::run('build', null, $values, $person);
Person::current(ada());
$say(['kind' => 'event', 'words' => 'Picnic tomorrow 14:00'], ada())->isGood()  →  false

// Neither can they get around it, by whatever way
Action::run('publish', null, ['kind' => 'post', 'text' => 'Hello'], ada())->isGood()  →  false
[visit('/do/publish?kind=post', ada())[0] === 200, Find::kind('post')->count()]  →  [false, 0]

// The first thing is the network itself, then comes a format of one's own, and then something in it
[str_contains(visit('/', olivia())[1], 'action="/do/shape_network"'), str_contains(visit('/', ada())[1], 'is still being built')]  →  [true, true]
Person::current(olivia());
Action::run('shape_network', null, ['_form' => '1', 'name' => 'Seeds', 'theme' => 'moss', 'language' => 'en', 'description' => 'people who swap seeds', 'privacy' => 'everyone', 'joining' => 'everyone'], olivia())->isGood()  →  true
str_contains(visit('/', olivia())[1], 'action="/do/shape"')  →  true
Person::current(olivia());
$outcome = Action::run('shape', null, ['_form' => '1', 'title' => 'Swap', 'parts' => ['text', 'new_picture', 'new_spot'], 'display' => 'cards', 'sort' => 'newest', 'like' => 'post', 'does' => ['talk'], 'who' => 'member', 'text' => 'giving seeds away', 'words' => 'Ten bags of borage'], olivia());
array_keys(Kind::used())  →  ['swap']
$draft = Idea::get((int) substr(strstr((string) $outcome->go, 'draft='), 6));
[$draft?->kind, $draft?->title, $say(['draft' => $draft?->id, 'words' => 'publish'], olivia())->isGood(), Idea::get((int) $draft?->id)?->state]  →  ['swap', 'Ten bags of borage', true, 'public']
[visit('/swaps', Person::guest())[0], str_contains(visit('/add', ada())[1], 'value="swap"'), str_contains(visit('/customize', olivia())[1], 'It is for giving seeds away.')]  →  [200, true, true]
$see($paths, 'with one format');
$bad  →  []

// From the shelf: choosing it is enough. What has something in it stays when everything else is taken away
Person::current(olivia());
$say(['kind' => 'event', 'words' => 'Picnic tomorrow 14:00'], olivia())->isGood()  →  true
$say(['kind' => 'poll', 'words' => 'Red or white?'], olivia());
Db::exec('DELETE FROM {idea} WHERE kind = \'poll\'');
[isset(Kind::used()['event']), isset(Kind::used()['poll']), visit('/events', ada())[0]]  →  [true, true, 200]
Person::current(olivia());
Action::run('empty_shelf', null, [], olivia())->isGood()  →  true
[isset(Kind::used()['event']), isset(Kind::used()['poll']), isset(Kind::used()['swap'])]  →  [true, false, true]
