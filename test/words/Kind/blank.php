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
$paths = ['/', '/?tab=new', '/?tab=you', '/?tab=following', '/me?tab=saved', '/me?tab=todo', '/me?tab=built', '/feed', '/sitemap.xml', '/search?words=a', '/menu/view?part=1', '/menu/local?of=/', '/menu/build', '/menu/build/examples', '/menu/people', '/menu/settings', '/menu/help', '/details?of=/', '/function?what=page:search', '/add?part=1', '/menu?part=1', '/menu?as=bar', '/menu/file/new?as=pull', '/say?words=Picnic+tomorrow', '/do/publish?kind=post', '/posts', '/@ada'];
foreach (Pages::all() as $page) { if (! $page->inner && ! $page->isData && ! $page->at && ! in_array($page->name, ['any', 'home'], true)) { $paths[] = '/' . strtr($page->name, '_', '/'); } }
$see($paths, 'empty');
$bad  →  []
count($paths) > 60  →  true

// Nothing ready-made is offered to anybody. Whoever may take it finds the shelf in the menu, or asks for it by its name
[str_contains(visit('/add', olivia())[1], 'value="event"'), str_contains(visit('/add', ada())[1], 'value="event"'), visit('/events', olivia())[0]]  →  [false, false, 404]
[str_contains(visit('/menu', olivia())[1], '/manage/kinds'), str_contains(visit('/menu', ada())[1], '/manage/kinds')]  →  [true, false]
$names = static function (string $words, Person $person): array { Person::current($person); return array_values(array_filter(array_map(static fn ($one) => $one['sends']['kind'] ?? null, Talk::offers($words)))); };
[$names('Picnic tomorrow 14:00', olivia()), $names('Event: Picnic tomorrow 14:00', olivia()), $names('Event: Picnic tomorrow 14:00', ada())]  →  [[], ['event'], []]
$say = static fn (array $values, Person $person) => Action::run('build', null, $values, $person);
Person::current(ada());
$say(['kind' => 'event', 'words' => 'Picnic tomorrow 14:00'], ada())->isGood()  →  false

// Neither can they get around it, by whatever way
Action::run('publish', null, ['kind' => 'post', 'text' => 'Hello'], ada())->isGood()  →  false
[visit('/do/publish?kind=post', ada())[0] === 200, Find::kind('post')->count()]  →  [false, 0]

// The first page is blank: it asks nothing and lists nothing. Visitors find there how to join, and nothing else
[substr_count(visit('/', olivia())[1], '<form'), str_contains(visit('/', olivia())[1], 'This page is blank'), str_contains(visit('/', ada())[1], 'There is nothing here yet.')]  →  [0, true, true]
[substr_count(visit('/', Person::guest())[1], '<form'), str_contains(visit('/', Person::guest())[1], 'class="menu-way"')]  →  [1, false]
// The network itself is described under "Settings", then comes a format of one's own, and then something in it
preg_match('~href="/do/shape_network[^"]*"~', visit('/menu/settings/network', olivia())[1])  →  1
Person::current(olivia());
Action::run('shape_network', null, ['_form' => '1', 'name' => 'Seeds', 'theme' => 'moss', 'language' => 'en', 'description' => 'people who swap seeds', 'privacy' => 'everyone', 'joining' => 'everyone'], olivia())->isGood()  →  true
[str_contains(visit('/add', olivia())[1], 'name="own"'), str_contains(visit('/add', ada())[1], '<form')]  →  [true, false]
Person::current(olivia());
$outcome = Action::run('shape', null, ['_form' => '1', 'title' => 'Swap', 'parts' => ['text', 'new_picture', 'new_spot'], 'display' => 'cards', 'sort' => 'newest', 'like' => 'post', 'does' => ['talk'], 'who' => 'member', 'sees' => 'each', 'text' => 'giving seeds away', 'words' => 'Ten bags of borage'], olivia());
array_keys(Kind::used())  →  ['swap']
$draft = Idea::get((int) substr(strstr((string) $outcome->go, 'about='), 6));
[$draft?->kind, $draft?->title, Action::run('release', $draft, [], olivia())->isGood(), Idea::get((int) $draft?->id)?->state]  →  ['swap', 'Ten bags of borage', true, 'public']
[visit('/swaps', Person::guest())[0], str_contains(visit('/add', ada())[1], 'value="swap"'), str_contains(visit('/menu/build/format/swap', olivia())[1], '/do/shape?kind=swap'), str_contains(visit('/menu?of=%2Fswaps', ada())[1], '/do/shape?')]  →  [200, true, true, false]
// A list shows what there is: here, that is one kind. It can become the first page
Person::current(olivia());
[preg_match('~<button[^>]*value="/swaps"~', (string) Wizard::ways($list = new Field('view', ['type' => 'view']))), preg_match('~<button[^>]*aria-current="true"[^>]*>.*?Swaps · Newest~', (string) Wizard::ways($list, ['kinds' => ['swap'], 'sort' => 'newest']))]  →  [1, 1]
$list = Action::run('publish', null, ['kind' => 'view', 'title' => 'Newest swaps', 'view' => '/swaps'], olivia())->made;
str_contains(visit($list->url(), Person::guest())[1], 'Ten bags of borage')  →  true
Action::run('start_with', $list, ['for' => 'everyone'], olivia());
[str_contains(visit('/', Person::guest())[1], 'Ten bags of borage'), str_contains(visit('/', ada())[1], 'Ten bags of borage')]  →  [true, true]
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
