<?php /* Every kind can be begun, asked for, published, kept as a template and taken back in the conversation; and nobody gets further there than anywhere else. */

require_once NF_APP_BASE . '/test/world.php';
require_once NF_APP_BASE . '/test/visit.php';
extract(world());
Person::current(olivia());
$say = static fn (array $values, ?Person $person = null) => Action::run('build', null, $values, $person ?? olivia());
$draft = static fn (Outcome $outcome): ?Idea => preg_match('/draft=(\d+)/', (string) $outcome->go, $match) ? Idea::get((int) $match[1]) : null;
// What somebody would answer to a question of each type
$answers = ['span' => 'tomorrow 14:00 – 16:00', 'moment' => 'tomorrow 14:00', 'date' => '2030-05-01', 'web' => 'https://example.com/roses', 'embed' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'email' => 'eve@example.com', 'number' => '5', 'money' => '5 EUR', 'lines' => "One\nTwo", 'rows' => "One\nTwo"];
$bad = [];
$skipped = [];
foreach (Kind::used() as $name => $kind) {
    if (! olivia()->may('publish', $name)) { continue; }
    try {
        $made = $draft($say(['kind' => $name, 'words' => 'Something new here']));
        if (! $made || $made->state !== 'draft' || $made->kind !== $name) { $bad[$name] = 'has not begun'; continue; }
        // Each page of the conversation shows it, and the question that is asked
        for ($n = 0; $n < 8 && ($missing = Talk::missing($made)); $n++) {
            $field = reset($missing);
            [$status, $text] = visit("/say?draft=$made->id", olivia());
            Person::current(olivia());
            if ($status !== 200 || ! str_contains($text, "data-ask=\"$field->name\"")) { $bad[$name] = "does not ask for $field->name"; break; }
            if ($field->type()->is('files')) { $skipped[$name] = true; $made->{$field->name} = $field->many ? [File::add(picture(), 'rose.png', olivia())] : File::add(picture(), 'rose.png', olivia()); $made->save(); continue; }
            $options = $field->type()->can('options') ? array_values(array_filter(array_map('strval', array_keys($field->options())))) : [];
            $outcome = $say(['draft' => $made->id, 'ask' => $field->name, 'words' => $options[0] ?? $answers[$field->type()->name] ?? 'An answer']);
            if ($outcome->problems) { $bad[$name] = "$field->name: " . implode(' ', $outcome->problems); break; }
            $made = Idea::get($made->id);
        }
        if (isset($bad[$name])) { continue; }
        // Kept, brought back, published, taken back
        $say(['draft' => $made->id, 'words' => "keep this as My $name"]);
        $again = $draft($say(['words' => "my $name"]));
        if (! $again || $again->id === $made->id || $again->kind !== $name) { $bad[$name] = 'does not come back as a template'; continue; }
        $outcome = $say(['draft' => $made->id, 'words' => 'publish']);
        if (Idea::get($made->id)->state !== 'public') { $bad[$name] = 'is not published: ' . json_encode($outcome->problems); continue; }
        [$status] = visit("/say?draft=$made->id", olivia());
        Person::current(olivia());
        if ($status !== 200) { $bad[$name] = "cannot be shown afterwards: $status"; }
        $say(['words' => 'undo']);
        if (Idea::get($made->id)->state !== 'draft') { $bad[$name] = 'cannot be taken back'; }
    } catch (\Throwable $error) { $bad[$name] = $error->getMessage() . ' in ' . basename($error->getFile()) . ':' . $error->getLine(); }
}
$bad  →  []

// What is being built is seen and changed only by those who build it
$mine = $draft($say(['kind' => 'post', 'words' => 'A secret plan'], ada()));
foreach ([ben(), Person::guest()] as $one) { foreach (["/say?draft=$mine->id", "/say?draft=$mine->id&ask=text", "/say?draft=$mine->id&part=1"] as $path) { if (str_contains(visit($path, $one)[1], 'secret plan')) { $bad[] = "$one->name $path"; } } }
$bad  →  []
Person::current(ben());
$say(['draft' => $mine->id, 'words' => 'And more'], ben());
Idea::get($mine->id)->text  →  '<p>A secret plan</p>'
$say(['draft' => $mine->id, 'words' => 'publish'], ben());
Idea::get($mine->id)->state  →  'draft'
[$say(['words' => 'Hello', 'kind' => 'post'], Person::guest())->isGood(), $say(['kind' => 'news', 'words' => 'I am the owner'], ben())->isGood(), $say(['kind' => 'kind', 'words' => 'New kind'], ben())->isGood()]  →  [false, false, false]

// A template that somebody keeps for themselves is offered to nobody else, in no way
Person::current(ada());
$template = Template::keep($mine, 'Hidden treasure');
Person::current(ben());
[Template::meant('Hidden treasure'), str_contains(Talk::reply('Hidden treasure'), "n$template->id"), str_contains(Talk::reply('templates'), 'Hidden treasure'), $draft($say(['template' => "n$template->id"], ben())) === null, visit($template->url(), ben())[0]]  →  [null, false, false, true, 404]
str_contains(json_encode(Tools::get('template')->fields['template']['options']()), 'Hidden treasure')  →  false

// What the menu opens: as a page of its own, and as a part that stands in a window; a format of one's own only for those who may make one
foreach (['/menu', '/menu/view', '/menu/file/new', '/add'] as $path) {
    foreach ([ada(), olivia()] as $one) { [$status, $text] = visit($path, $one); if ($status !== 200 || substr_count($text, 'class="menu-way"') !== ($one->name === 'ada' ? 8 : 7)) { $bad[] = "$one->name $path $status"; } [$status, $text] = visit("$path?part=1", $one); if ($status !== 200 || ! str_contains($text, '<h2') || str_contains($text, '<html')) { $bad[] = "$one->name $path as a part"; } }
}
$bad  →  []
[str_contains(visit('/add', ada())[1], 'name="own"'), str_contains(visit('/add', olivia())[1], 'name="own"'), str_contains(visit('/menu', ada())[1], 'href="/do/shape_network'), str_contains(visit('/menu', ada())[1], 'href="/manage/'), str_contains(visit('/menu', olivia())[1], 'href="/manage/')]  →  [false, true, false, false, true]
// Visitors look, or they join. What more they can do, somebody has decided for a format: then they are asked one question after the other
array_map(static fn ($path) => visit($path, Person::guest())[0], ['/menu', '/add', '/menu/file', '/menu/settings', '/do/publish?kind=event'])  →  [200, 401, 200, 404, 401]
welcomes('event', 'publish');
[str_contains(visit('/add', Person::guest())[1], 'href="/do/publish?kind=event"'), substr_count(visit('/add', Person::guest())[1], '/do/publish?kind='), str_contains(visit('/do/publish?kind=event&step=title', Person::guest())[1], 'name="_step" value="title"')]  →  [true, 1, true]
// Every list can be seen in another way, and shows itself like this from then on
Person::current(ada());
foreach (Kind::used() as $kind) {
    if ($kind->places) { continue; }
    $path = "/$kind->address";
    if (! str_contains(visit('/menu/local/list?of=' . rawurlencode($path), ada())[1], 'name="of" value="' . $path . '"><input type="hidden" name="display"')) { $bad[] = "$path does not say how it is shown"; }
    if (! str_contains(visit("/do/set_view?of=$path&step=sort&part=1", ada())[1], 'name="sort"')) { $bad[] = "$path cannot be put in order"; }
}
$bad  →  []
Person::current(ada());
Action::run('set_view', null, ['of' => '/photos', 'display' => 'table', 'sort' => 'title', 'size' => '50'], ada())->go  →  '/photos'
Person::current(ada());
View::usual('/photos')  →  ['sort' => 'title', 'display' => 'table', 'size' => '50']
Action::run('undo', null, ['step' => 'last'], ada())->isGood()  →  true
[View::usual('/photos'), (array) Idea::get(ada()->id)->usual]  →  [[], []]
// Somebody else's list, or one that may not be seen, tells nothing
[View::at('/manage/people'), str_contains(visit('/menu/local?of=' . rawurlencode('/manage/people'), ada())[1], '/do/set_view'), Action::run('set_view', null, ['of' => 'https://example.com/', 'start' => 'me'], ada())->isGood()]  →  [null, false, false]

// Without scripts, everything has an address
Person::current(ada());
[visit('/say?words=' . rawurlencode('Picnic tomorrow'), ada())[0], visit('/say?look=' . rawurlencode('/manage/system'), ada())[0], visit('/say', Person::guest())[0]]  →  [200, 200, 401]
str_contains(visit('/say?look=' . rawurlencode('/manage/system'), ada())[1], 'Work in the background')  →  false
