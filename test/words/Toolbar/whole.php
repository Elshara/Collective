<?php /* Toolbars from the first question to the last: who sees them, what stands in them for whom, and what nobody may find out by them. */

require_once NF_APP_BASE . '/test/visit.php';
$row = static fn (array $what, array $more = []) => $more + ['stands' => 'top', 'entries' => array_map(static fn ($one) => ['what' => $one], $what)];
$sees = static function (Person $person, string $title, string $path = '/photos') { [$status, $text] = visit($path, $person); return $status === 200 && str_contains($text, "aria-label=\"$title\""); };
make('photo', ['title' => 'Red'], ben());

// What a member puts together is for that member: something else is not on offer
Person::current(ada());
Action::run('publish', null, ['kind' => 'toolbar', 'title' => 'Mine', 'audience' => 'everyone'] + $row(['page:search']), ada())->isGood()  →  false
$mine = Action::run('publish', null, ['kind' => 'toolbar', 'title' => 'Mine'] + $row(['page:search', 'menu:file/new', 'deed:edit']), ada())->made;
[$mine->audience, $mine->state]  →  ['me', 'public']
[$sees(ada(), 'Mine'), $sees(ben(), 'Mine'), $sees(olivia(), 'Mine'), $sees(Person::guest(), 'Mine')]  →  [true, false, false, false]

// Whoever looks after the network can put one together for all
$all = Action::run('publish', null, ['kind' => 'toolbar', 'title' => 'For all', 'audience' => 'members'] + $row(['page:search', 'page:settings', 'deed:pin']), olivia())->made;
[$sees(ada(), 'For all'), $sees(ben(), 'For all'), $sees(Person::guest(), 'For all')]  →  [true, true, false]
Action::run('edit', $all, ['audience' => 'everyone', '_alone' => 1, 'step' => 'audience'], olivia())->isGood()  →  true

// Everybody meets in it what is open to them: visitors no settings, and whoever has nothing to pin, no button for it
$holds = static function (Person $person, string $path = '/photos') { preg_match('~aria-label="For all".*?</div>~s', visit($path, $person)[1], $found); preg_match_all('~data-key="([^"]+)"~', $found[0] ?? '', $keys); return $keys[1]; };
[$holds(ada()), $holds(Person::guest())]  →  [['page:search', 'page:settings'], ['page:search']]
$post = make('post', ['title' => 'Tea'], ada());
[$holds(ada(), $post->url()), $holds(ben(), $post->url())]  →  [['page:search', 'page:settings', 'deed:pin'], ['page:search', 'page:settings']]

// In a network that opens nothing to visitors, there is nothing in it for them, and so there is no toolbar
Setting::set('privacy', 'chosen');
$page = make('page', ['title' => 'Hello', 'name' => 'hello', 'audience' => 'everyone'], olivia());
[visit('/hello', Person::guest())[0], $sees(Person::guest(), 'For all', '/hello'), $sees(ada(), 'For all', '/hello')]  →  [200, false, true]
Setting::set('privacy', 'everyone');

// Whoever does not look after the network any more has put it together for nobody but themselves
$dina = person_called('dina', 'administrator');
$hers = Action::run('publish', null, ['kind' => 'toolbar', 'title' => 'Of Dina', 'audience' => 'members'] + $row(['page:search']), $dina)->made;
$sees(ada(), 'Of Dina')  →  true
Db::exec('DELETE FROM {link} WHERE source = ? AND relation = \'role\'', [$dina->id]); $dina->ranks = []; $dina->save(); Person::forgetRoles();
$may = $dina->may('shape_network');
[$may, $sees(ada(), 'Of Dina')]  →  [$may, $may]

// Put away: only for whoever has done it, and it comes back
Action::run('put_away', $all, [], ben())->isGood()  →  true
[$sees(ben(), 'For all'), $sees(ada(), 'For all')]  →  [false, true]
Action::run('put_away', $all, [], ben())->isGood()  →  true
$sees(ben(), 'For all')  →  true

// A menu at the top of one's own: only what stands in it, and a button that leads to everything
$bar = Action::run('publish', null, ['kind' => 'toolbar'] + $row(['page:search', 'kind:photo'], ['stands' => 'bar']), ben())->made;
$text = visit('/photos', ben())[1];
[$bar->title, substr_count($text, 'class="menu-way"'), str_contains($text, 'menu-all is-always'), str_contains(visit('/menu', ben())[1], 'data-key="add:post"')]  →  ['The menu at the top', 2, true, true]
str_contains(visit('/photos', ada())[1], 'menu-all is-always')  →  false

// What is gone, or was never there, does no harm; and one that holds another that holds the first ends somewhere
$gone = make('post', ['title' => 'Soon gone'], ada());
$one = make('toolbar', $row(["idea:$gone->id", 'kind:nonsense', 'deed:nonsense', 'nonsense', 'page:search'], ['title' => 'Rest']), ada());
$sees(ada(), 'Rest')  →  true
Action::run('delete', $gone, [], ada())->isGood()  →  true
$keys = static fn (Idea $toolbar) => array_column(array_filter(Toolbar::entries($toolbar, Menu::at('/')), 'is_array'), 'key');
Person::current(ada());
$keys($one)  →  ['page:search']
$first = make('toolbar', $row(['page:search'], ['title' => 'First', 'stands' => 'inside']), ada());
$second = make('toolbar', $row(["idea:$first->id"], ['title' => 'Second', 'stands' => 'menu']), ada());
$first->entries = [['what' => 'page:home'], ['what' => "idea:$second->id"]]; $first->save();
[count($keys($second)), count(Menu::at('/')->flat()) < 2000, visit('/photos', ada())[0]]  →  [1, true, 200]

// Somebody else cannot see it, change it, fill it or put it away, and does not learn that it is there
$status = static fn (string $path, Person $person) => visit($path, $person)[0];
// Whoever has not signed in is asked to do so at the address of an idea that is closed to them
$is = static fn (string $path) => [$status($path, ben()), $path[1] === 't' ? 0 : $status($path, Person::guest())];
$never = 999999;
$paths = ['/menu/own/menu/%d', '/menu/own/change/%d', '/toolbars/%d', '/do/edit?about=%d', '/do/put_in?about=%d', '/do/put_away?about=%d', '/menu/own/put?what=idea:%d', '/menu/own/put?what=page:search&in=%d', '/menu/own/what?what=idea:%d', '/menu/local?about=%d', '/menu/local/known?about=%d', '/details?about=%d', '/function?what=deed:pin&about=%d', '/function?what=idea:%d'];
array_values(array_filter($paths, static fn ($path) => $is(sprintf($path, $mine->id)) !== $is(sprintf($path, $never))))  →  []
$says = static fn (string $path, int $id) => strtr(strip_tags((string) preg_replace('~<(script|style)\b.*?</\1>~s', '', (string) strstr(visit(sprintf($path, $id), ben())[1], '<main'))), [(string) $id => '#']);
array_values(array_filter($paths, static fn ($path) => $says($path, $mine->id) !== $says($path, $never)))  →  []
[Action::run('put_in', $mine, ['what' => 'page:home'], ben())->isGood(), Action::run('put_away', $mine, [], ben())->isGood(), Action::run('put_in', $all, ['what' => 'page:home'], ben())->isGood()]  →  [false, false, false]

// Nor does somebody learn by the words that they type which functions others have
Person::current(ben());
[Menu::at('/')->means("menu:own/menu/$mine->id"), Menu::at('/')->means("idea:$mine->id"), Menu::at('/')->means('do:shape_network'), Menu::at('/')->means('page:manage_people')]  →  [null, null, null, null]
Action::run('publish', null, ['kind' => 'toolbar', 'title' => 'Try'] + $row(["idea:$mine->id"]), ben())->isGood()  →  false
Action::run('publish', null, ['kind' => 'toolbar', 'title' => 'Try'] + $row(["idea:$never"]), ben())->isGood()  →  false
