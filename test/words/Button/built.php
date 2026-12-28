<?php /* Buttons that somebody builds in a network that begins with nothing: on a page and on a format, each of the five ways, and who meets them. */

require_once NF_APP_BASE . '/test/visit.php';
clear(); Idea::forget();
Setting::set('owner', olivia()->name);
Kind::blank();
Setting::set('privacy', 'chosen');
Person::current(olivia());
$make = static function (array $values, ?Person $person = null): Idea { Person::current($person ?? olivia()); $outcome = Action::run('publish', null, $values + ['_form' => '1'], Person::current()); if (! $outcome->isGood() || ! $outcome->made) { throw new \Exception($outcome->message . ' ' . json_encode($outcome->problems)); } return $outcome->made; };
$page = $make(['kind' => 'page', 'title' => 'Welcome', 'text' => 'Come in', 'audience' => 'everyone']);
$format = make('kind', ['name' => 'plant', 'title' => 'Plant', 'plural' => 'Plants', 'on' => true, 'fields' => [['name' => 'stage', 'title' => 'Stage', 'type' => 'choice', 'options' => ['seed' => 'Seed', 'grown' => 'Grown']]]], olivia());
$plant = $make(['kind' => 'plant', 'title' => 'Tomato', 'stage' => 'seed', 'audience' => 'members'], ada());

// Each of the five ways. On a page, who can see it follows the page, so nothing is asked about it; on a format, it has to be said
$on = ['kind' => 'action', 'place' => $page->id];
$rules = $make(['kind' => 'page', 'title' => 'Our rules', 'text' => 'Be kind', 'audience' => 'members']);
$opens = $make($on + ['title' => 'Our rules', 'does' => 'open', 'opens' => "idea:$rules->id"]);
$joins = $make($on + ['title' => 'Join us', 'does' => 'open', 'opens' => 'page:sign_up']);
$adds = $make($on + ['title' => 'One more plant', 'does' => 'add', 'adds' => 'plant']);
$acts = $make($on + ['title' => 'Save this plant', 'does' => 'act', 'with' => $plant->url(), 'deed' => 'save']);
$keeps = $make($on + ['title' => 'I have read this', 'does' => 'keep', 'after' => 'Read']);
[$opens->state, $opens->audience]  →  ['public', 'everyone']
Action::run('publish', null, ['_form' => '1', 'kind' => 'action', 'title' => 'Grown', 'kinds' => ['plant'], 'does' => 'keep'], olivia())->problems  →  ['audience' => 'This is needed.']
$grows = $make(['kind' => 'action', 'title' => 'It has grown', 'kinds' => ['plant'], 'does' => 'set', 'sets' => 'stage', 'value' => 'grown', 'lends' => '1', 'audience' => 'members']);
$checks = $make(['kind' => 'action', 'title' => 'Checked by us', 'kinds' => ['plant'], 'does' => 'keep', 'audience' => 'me']);

// Nobody meets a door that is closed to them: visitors find only what they can open, members find neither the way to join nor what others keep for themselves
$sees = static function (string $path, Person $person) use ($opens, $joins, $adds, $acts, $keeps, $grows, $checks): array { [, $html] = visit($path, $person); return array_values(array_filter(['Our rules', 'Join us', 'One more plant', 'Save this plant', 'I have read this', 'It has grown', 'Checked by us'], static fn ($title) => (bool) preg_match('~<(a|button)\b[^>]*>(?:(?!</\1>).)*<span[^>]*>' . $title . '~s', $html))); };
$sees($page->url(), Person::guest())  →  ['Join us']
$sees($page->url(), ada())  →  ['Our rules', 'One more plant', 'Save this plant', 'I have read this']
$sees($plant->url(), ben())  →  ['It has grown']
$sees($plant->url(), olivia())  →  ['It has grown', 'Checked by us']
[visit($plant->url(), Person::guest())[0], visit($grows->url(), Person::guest())[0], visit($checks->url(), ada())[0]]  →  [401, 401, 404]

// What they do: the program remembers who has pressed one, and changes what the other is made for, with the rights that its maker has lent
$press = static function (string $name, Idea $idea, Person $person): string { Person::current($person); $outcome = Action::run($name, $idea, [], $person); return $outcome->isGood() ? $outcome->message : 'no'; };
[$press("n$keeps->id", $page, ada()), Link::count($page->id, "n$keeps->id"), $press("n$keeps->id", $page, ada()), Link::count($page->id, "n$keeps->id")]  →  ['Read.', ['' => 1], 'Taken back.', []]
[$press("n$grows->id", $plant, ben()), Idea::get($plant->id)->stage, $press('edit', $plant, ben())]  →  ['Noted.', 'grown', 'no']
$undo = Action::run('undo', null, ['step' => 'last'], ben());
[$undo->isGood(), Idea::get($plant->id)->stage]  →  [true, 'seed']
// Without lent rights, only those can press it who may change the idea anyway
Action::run('edit', $grows, ['lends' => ''], olivia());
Words::forget();
[$press("n$grows->id", $plant, ben()), $press("n$grows->id", $plant, ada()), $sees($plant->url(), ben())]  →  ['no', 'Noted.', []]

// Whoever cannot see a button never learns that there is one: not by its page, in the terminal, by the interface or in the history
$said = static function (string $words, Person $person): string { Person::current($person); try { $answer = Command::run(Command::read(Terminal::split($words)), $person); return is_string($answer) ? $answer : ($answer instanceof Outcome ? $answer->message : 'found'); } catch (Problem $problem) { return $problem->getMessage(); } };
$same = static fn (string $words) => str_replace('99999', (string) $checks->id, $said(strtr($words, ['{n}' => '99999']), ada())) === $said(strtr($words, ['{n}' => (string) $checks->id]), ada());
[$same("n{n} $plant->id"), $same('help n{n}'), $same('{n}'), str_contains($said('help actions', ada()), 'Checked'), str_contains($said('help actions', olivia()), 'Checked')]  →  [true, true, true, false, true]
[visit("/do/n$checks->id?about=$plant->id", ada())[0], visit("/do/n99999?about=$plant->id", ada())[0]]  →  [404, 404]
$press("n$checks->id", $plant, olivia());
str_contains(visit('/api', ada())[1], 'Checked')  →  false

// Whoever looks after an idea learns who has changed it with a button, and can take it back. Who has pressed one that only remembers it is told to nobody
Action::run('edit', $grows, ['lends' => '1'], olivia());
Words::forget();
Person::current(ada());
Action::run('edit', $plant, ['stage' => 'seed'], ada());
$press("n$grows->id", $plant, ben());
$done = static fn (Idea $idea, Person $person) => array_map(static fn ($row) => [$row['action'], $row['person']], History::of(['idea' => $idea->id, 'for' => $person], 1));
$done($plant, ada())  →  [["n$grows->id", ben()->id]]
$row = History::of(['idea' => $plant->id], 1)[0];
[History::mayTakeBack($row, ada()), History::mayTakeBack($row, ben()), History::mayTakeBack($row, cora()), History::mayTakeBack($row, person_called('dina'))]  →  [true, true, true, false]
$press("n$keeps->id", $page, ben());
[$done($page, ben()) === [["n$keeps->id", ben()->id]], $done($page, olivia()) === [["n$keeps->id", ben()->id]]]  →  [true, false]

// A button that is gone is nowhere any more, and what it has changed stays
foreach ([$keeps, $grows] as $one) { Action::run('delete', $one, [], olivia()); }
Words::forget();
[$sees($page->url(), ada()), $sees($plant->url(), ada()), Idea::get($plant->id)->stage]  →  [['Our rules', 'One more plant', 'Save this plant'], [], 'grown']
[$done($page, olivia()) === [["n$keeps->id", ben()->id]], $done($plant, ada()) === [["n$grows->id", ben()->id]]]  →  [false, true]
[visit('/me?tab=history', ben())[0], visit("/history?idea=$plant->id", ada())[0], visit('/manage/history', olivia())[0]]  →  [200, 200, 200]
