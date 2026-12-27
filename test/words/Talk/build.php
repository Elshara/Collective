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

// Without scripts, everything has an address
Person::current(ada());
[visit('/say?words=' . rawurlencode('Picnic tomorrow'), ada())[0], visit('/say?look=' . rawurlencode('/manage/system'), ada())[0], visit('/say', Person::guest())[0]]  →  [200, 200, 401]
str_contains(visit('/say?look=' . rawurlencode('/manage/system'), ada())[1], 'Work in the background')  →  false
