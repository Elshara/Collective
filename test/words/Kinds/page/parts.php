<?php /* What stands on a page is shown to those who may see it, and nothing tells anybody else that there is more. */

require_once NF_APP_BASE . '/test/visit.php';
Setting::set('privacy', 'chosen');
$dina = person_called('dina');
$page = make('page', ['title' => 'Welcome', 'text' => '<p>Come in, all of you.</p>', 'audience' => 'everyone'], olivia());
$make = static fn (string $text, string $audience, string $state = 'public') => make('text', ['text' => "<p>$text</p>", 'place' => $page->id, 'audience' => $audience, 'state' => $state], olivia());
$make('Apples for everyone', 'everyone'); $make('Bananas for members', 'members'); $make('Cherries for me', 'me'); $make('Dates are not ready', '', 'draft');
make('view', ['title' => 'Every elderberry', 'view' => ['kinds' => ['photo']], 'place' => $page->id, 'audience' => 'members'], olivia());
$page->add($secret = make('post', ['title' => 'Figs for Ben', 'audience' => 'people'], ada())); Link::add($secret->id, 'invites', ben()->id); $page->add(make('post', ['title' => 'Grapes', 'audience' => 'everyone'], ada())); $page->add(make('post', ['title' => 'Honeydew', 'state' => 'draft'], ada()));
$words = ['Come in', 'Apples', 'Bananas', 'Cherries', 'Dates', 'elderberry', 'Figs', 'Grapes', 'Honeydew'];
$sees = static function (string $path, ?Person $person) use ($words): array { [$status, $text] = visit($path, $person ?? Person::guest()); return $status === 200 ? array_values(array_filter($words, static fn ($word) => str_contains($text, $word))) : [$status]; };

// On the page, and in every other form of it
$sees($page->url(), null)  →  ['Come in', 'Apples', 'Grapes']
$sees($page->url(), $dina)  →  ['Come in', 'Apples', 'Bananas', 'Grapes']
$sees($page->url(), ben())  →  ['Come in', 'Apples', 'Bananas', 'Figs', 'Grapes']
array_diff($words, $sees($page->url(), olivia()))  →  [4 => 'Dates', 6 => 'Figs', 8 => 'Honeydew']
[$sees($page->url() . '.md', null), $sees($page->url() . '.json', null)]  →  [['Come in', 'Apples', 'Grapes'], ['Come in', 'Apples', 'Grapes']]
array_map(static fn ($who) => count($page->record($who)['parts']), [Person::guest(), $dina, ben(), olivia()])  →  [2, 4, 5, 5]

// Search finds the page by words that everybody can read there, and by no others
$finds = static fn (string $word, ?Person $person): bool => (new Find(['kinds' => Find::searched()[''], 'words' => $word], $person ?? Person::guest()))->ids(5) === [$page->id];
[$finds('apples', null), $finds('bananas', null), $finds('bananas', $dina), $finds('cherries', olivia())]  →  [true, false, false, false]

// A part has no page of its own, and only its author is told that a draft is one
$at = static fn (string $word, ?Person $person) => visit('/texts/' . Db::value("SELECT id FROM {idea} WHERE kind = 'text' AND text LIKE ?", ["%$word%"]), $person ?? Person::guest());
[$at('Apples', null)[0], $at('Apples', null)[2] === $page->url() . '#idea-' . Db::value("SELECT id FROM {idea} WHERE kind = 'text' AND text LIKE '%Apples%'")]  →  [301, true]
[$at('Bananas', null)[0], $at('Cherries', ben())[0], $at('Dates', $dina)[0], visit('/texts/99999', Person::guest())[0]]  →  [401, 404, 404, 401]
[visit('/texts', Person::guest())[0], visit('/texts', olivia())[0]]  →  [401, 404]

// When the page is only for members, everything that follows it is as well
Person::current(olivia());
$isDone = Action::run('edit', $page, ['title' => 'Welcome', 'text' => '', 'audience' => 'members'], olivia())->isGood();
$isDone  →  true
$sees($page->url(), null)  →  [401]
