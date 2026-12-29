<?php
/**
 * Moves a network with something of everything to another, empty one, and compares every value, connection and file. Then a
 * member moves with their own ideas, in each format that can be written and read.
 *
 *     php test/move.php
 */
namespace Collective;

require __DIR__ . '/network.php';
require dirname(__DIR__) . '/collective/start.php';
require __DIR__ . '/makers.php';
require __DIR__ . '/world.php';

$checks = $failures = 0;
$begun = microtime(true);

/** Tells whether two values are the same, and shows them if not. */
function same(string $what, mixed $is, mixed $should): void {
    global $checks, $failures;
    $checks++;
    if ($is === $should) { return; }
    $failures++;
    $show = static fn ($value) => mb_substr(json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '?', 0, 700);
    echo "FAILED $what\n  is:     {$show($is)}\n  should: {$show($should)}\n";
}

/** Begins anew: an empty network that belongs to somebody, without any files. */
function empty_network(array $people = [], bool $isBlank = false): Person {
    foreach (glob(getenv('COLLECTIVE_FILES') . '/*') ?: [] as $folder) { exec('rm -rf ' . escapeshellarg($folder)); }
    if (! getenv('TEST_DSN')) { Db::disconnect(); }
    \fresh_network();
    Idea::forget(); Words::forget(); Person::forgetRoles(); Person::current(null); Text::language('');
    foreach (Db::all('SELECT id FROM {idea} LIMIT 1') as $row) { throw new \Exception('The network is not empty'); }
    $owner = Network::found(['name' => 'New place', 'owner' => 'Olivia', 'email' => 'olivia@example.com', 'password' => 'a long password'] + ($isBlank ? [] : ['formats' => 'all']));
    foreach ($people as $name) { Account::make(['email' => "$name@example.com", 'title' => ucfirst($name), 'password' => 'a long password']); }
    return $owner;
}

/** Keeps the files of the network, so that they can be fetched from their old addresses later, as long as it is online. */
function still_online(): void {
    $GLOBALS['old'] = sys_get_temp_dir() . '/move-' . getmypid();
    exec('rm -rf ' . escapeshellarg($GLOBALS['old']) . '; cp -r ' . escapeshellarg(getenv('COLLECTIVE_FILES')) . ' ' . escapeshellarg($GLOBALS['old']));
    Http::$instead = static function (string $url): array {
        $path = $GLOBALS['old'] . preg_replace('~^https://network\.example/files|\?.*$~', '', rawurldecode($url));
        return ['status' => is_file($path) ? 200 : 404, 'headers' => [], 'body' => is_file($path) ? file_get_contents($path) : '', 'url' => $url, 'error' => ''];
    };
}

/** Writes everything into a file and returns the file. */
function taken(Person $person, array $choice, string $format, array $options = []): Archive {
    $export = Export::begin($person, $choice, $format, $options + ['files' => true, 'answers' => false, 'mails' => false]);
    while ($export->stage === 'running') { $export->work(0.05); }
    if ($export->stage !== 'finished') { throw new \Exception("$format: $export->stage $export->error"); }
    copy($export->written(), $path = tempnam(sys_get_temp_dir(), 'move'));
    $GLOBALS['remove'][] = $path;
    return new Archive($path, (string) $export->called);
}

/** Takes everything over as the form suggests it. */
function brought(Person $person, Archive $file, array $values = []): Import {
    Person::current($person);
    $import = Idea::make('import', [], $person)->save();
    copy($file->path, $copy = $file->path . '-copy');
    $import->bring([[$copy, $file->name]])->look();
    $values += array_map(static fn ($field) => $field->default, Action::fields(Actions::get('begin_import'), [$import], []));
    $values['audience'] ??= 'everyone'; // of what nobody has said it about; everything else stays with those who could see it
    $outcome = Action::run('begin_import', $import, array_filter($values, static fn ($value) => $value !== null), $person);
    if (! $outcome->isGood()) { throw new \Exception('begin_import: ' . json_encode($outcome->toArray(), JSON_UNESCAPED_UNICODE)); }
    $import = Idea::get($import->id);
    while ($import->stage === 'running') { $import->work(0.05); }
    if ($import->stage !== 'finished') { throw new \Exception("Import: $import->stage $import->error"); }
    Person::current(null);
    return $import;
}

/** Everything that is in the network, by kind and title: without numbers and times that are different by nature. */
function everything(): array {
    $ideas = [];
    Person::current(Person::of((string) Setting::get('owner')));
    $names = Db::pairs('SELECT id, CONCAT(kind, \' \', CASE WHEN title <> \'\' THEN title ELSE SUBSTR(text, 1, 30) END) FROM {idea}');
    $clean = static function (mixed $value) use (&$clean, $names): mixed {
        if (is_array($value)) {
            if (isset($value['id'], $value['url']) && isset($value['kind'])) { return $names[$value['id']] ?? '?'; }
            if (isset($value['id'], $value['url'])) { unset($value['id'], $value['url']); }
            return array_map($clean, $value);
        }
        if (! is_string($value)) { return $value; }
        // Files are compared by what is in them
        return preg_replace_callback('~(?:https://network\.example)?/files/[\w-]{2}/([\w-]+)/([^"\s<>?]+)~', static fn ($match) => 'file ' . substr(sha1((string) @file_get_contents(Files::path($match[1], $match[2]) ?: 'x')), 0, 10), $value);
    };
    foreach (Db::column('SELECT id FROM {idea} WHERE kind NOT IN (\'import\', \'export\', \'tag\', \'outlet\', \'chat\', \'message\') AND state <> \'deleted\' ORDER BY id') as $id) {
        $idea = Idea::get((int) $id);
        $record = Export::whole($idea, true);
        unset($record['id'], $record['created'], $record['changed'], $record['url'], $record['more']['sources']);
        if (isset($record['holds'])) { $record['holds'] = array_map(static fn ($id) => $names[$id] ?? '?', $record['holds']); }
        foreach (['solution'] as $name) { if (isset($record['more'][$name])) { $record['more'][$name] = $names[$record['more'][$name]] ?? '?'; } }
        foreach (['about_idea', 'with'] as $name) { if (isset($record['values'][$name])) { $record['values'][$name] = $names[$record['values'][$name]] ?? '?'; } }
        foreach (['helpers'] as $name) { if (is_array($record['values'][$name] ?? null)) { $record['values'][$name] = array_map(static fn ($id) => $names[$id] ?? '?', $record['values'][$name]); } }
        if (str_starts_with((string) ($record['values']['opens'] ?? ''), 'idea:')) { $record['values']['opens'] = 'idea:' . ($names[(int) substr($record['values']['opens'], 5)] ?? '?'); }
        foreach ((array) ($record['values']['entries'] ?? []) as $n => $entry) { $record['values']['entries'][$n]['what'] = preg_replace_callback('~^(idea:|deed:n|menu:own/menu/)(\d+)~', static fn ($match) => $match[1] . ($names[(int) $match[2]] ?? '?'), $entry['what']); }
        if ($idea->kind === 'person') { unset($record['published']); }
        $record['links'] = [];
        foreach (Db::all('SELECT relation, target, value, number, created FROM {link} WHERE source = ? AND relation <> \'reports\' AND relation <> \'reads\' ORDER BY relation, target', [$id]) as $link) { $record['links'][] = preg_replace_callback('/^n(\d+)$/', static fn ($match) => 'pressed ' . ($names[(int) $match[1]] ?? '?'), $link['relation']) . ' ' . ($names[$link['target']] ?? '?') . " $link[value] " . ($link['number'] === null ? '' : $link['number'] + 0); }
        sort($record['links']);
        $ideas[$names[$id]] = $clean($record);
    }
    Person::current(null);
    $sort = static function (array $list) use (&$sort): array { if (! array_is_list($list)) { ksort($list); } return array_map(static fn ($one) => is_array($one) ? $sort($one) : $one, $list); };
    return $sort($ideas);
}

// 1. The whole network
empty_network();
Db::exec('DELETE FROM {idea}'); Db::exec('DELETE FROM {account}');
Idea::forget();
$made = world();
$addresses = array_map(static fn ($idea) => $idea->url(true), $made);
$before = everything();
$file = taken(olivia(), ['what' => 'network'], 'archive', ['mails' => true]);
$settings = Export::settings();

$owner = empty_network([], true); // a blank slate: what the other network has comes along, its choice of formats as well
$import = brought($owner, $file, ['roles' => true, 'letters' => false]);
$after = everything();
$pages = ['page About us', 'page How we treat each other', 'page Privacy'];
same('Nothing is missing', array_keys(array_diff_key($before, $after)), []);
same('Nothing else is there', array_keys(array_diff_key($after, $before, array_flip($pages))), []);
foreach (array_intersect_key($before, $after) as $name => $record) {
    foreach ($record as $fact => $value) { same("$name: $fact", $after[$name][$fact] ?? null, $value); }
    same("$name: nothing else", array_values(array_diff(array_keys($after[$name] ?? []), array_keys($record))), []);
}
same('The settings are the same', Export::settings(), $settings);
same('Nothing is told as a problem', (array) $import->remarks, []);
foreach ($addresses as $name => $address) {
    $path = substr($address, strlen('https://network.example'));
    $found = Page::find($path)?->idea ?? Idea::formerly($path); // see Page/serve.php
    same("The old address of “{$name}” still leads there", $found?->headline(), (in_array($name, ['line', 'way', 'keep', 'one', 'beside'], true) ? $made['welcome'] : ($made[$name]->parent ? $made[$made[$name]->root === $made['post']->id ? 'post' : 'question'] : $made[$name]))->headline());
}

// 2. Once more: nothing is there twice
$again = brought(Person::of((string) Setting::get('owner')), $file, ['roles' => true, 'letters' => false]);
same('The second time brings nothing new', [(int) ($again->counts['made'] ?? 0), (int) ($again->counts['links'] ?? 0)], [0, 0]);
same('Everything is as before', array_keys(everything()), array_keys($after));

// 3. A member takes along what is theirs, and brings it into another network. Some formats cannot hold everything: a comment
// on what somebody else has written has nothing to stand under, WordPress has no spaces, a calendar knows events only, a
// page or a text for reading comes back as one article, and a list of feeds as bookmarks.
$holds = ['folders' => 21, 'markdown' => 21, 'csv' => 21, 'workbook' => 21, 'wordpress' => 20, 'atom' => 22, 'rss' => 22, 'html' => 1, 'text' => 1, 'ics' => 1, 'opml' => 2];
$files = [];
empty_network();
Db::exec('DELETE FROM {idea}'); Db::exec('DELETE FROM {account}');
Idea::forget();
world();
$mine = array_filter(everything(), static fn ($record) => ($record['person'] ?? '') === 'person Ada Lovewell');
$tools = array_column(array_filter($mine, static fn ($record) => Kinds::get($record['kind'])->isTool), 'title'); // buttons and toolbars work in a network of this kind only
still_online();
foreach (['archive', 'json', ...array_keys($holds)] as $format) { $files[$format] = taken(ada(), ['what' => 'mine'], $format); }
foreach ($files as $format => $file) {
    empty_network(['ada']);
    $ada = Person::of('ada');
    try { $import = brought($ada, $file); } catch (\Throwable $e) { same("$format can be read", $e->getMessage(), ''); continue; }
    $there = array_filter(everything(), static fn ($record) => ($record['person'] ?? '') === 'person ' . Person::of('ada')->title);
    $titles = static fn (array $records) => array_values(array_unique(array_filter(array_map(static fn ($one) => $one['title'] ?? '', $records))));
    [$is, $should] = [$titles($there), $titles($mine)];
    sort($is); sort($should);
    if (! in_array($format, ['wordpress', 'atom', 'rss'], true) && ($holds[$format] ?? 20) > 16) {
        // Ben does not move along, so of those who help only Ada is still there
        [$done, $step] = array_map(static fn ($title) => Idea::written($title), ['Dig the hole', 'Fill it with water']);
        same("$format: what is done is still done", [$done?->done, $step?->done, $step?->ends, $done?->belongsTo()?->howFar()], [1700200000, null, 1800020000, [1, 2]]);
        same("$format: whoever helps still helps", [$done?->helpers, $step?->helpers, Link::sources((int) $step?->id, 'helps')], [null, [$ada->id], [$ada->id]]);
    }
    if (in_array($format, ['archive', 'json'], true)) {
        same("$format: all titles", $is, $should);
        same("$format: the profile", [Person::of('ada')->text, Person::of('ada')->pronouns, Person::of('ada')->country], ['<p>I grow <b>roses</b>.</p>', 'she/her', 'IT']);
        // Here everything has other numbers: an answer still belongs to its sentence, and leads to the same photo
        $own = Find::kind('sentence', ['where' => [['fills', 'filled']]], $ada)->ideas(1); $own = reset($own) ?: null;
        same("$format: the filled sentence", [Idea::get((int) (((array) $own?->fills)[0] ?? 0))?->headline(), Idea::get((int) ($own?->said['3'][2] ?? 0))?->title, $own?->said['what'][0] ?? null], ['I grow ___ with ___ in ___.', 'Red', 'roses']);
        continue;
    }
    same("$format: as many ideas as it can hold", count($there), $holds[$format]);
    if ($holds[$format] < 16) { continue; }
    same("$format: nothing is lost but what it cannot hold", array_values(array_diff($should, $is)), [...array_values(array_intersect($should, $tools)), ...$format === 'wordpress' ? ['Rose growers'] : []]);
    // Dates, places, answers and pictures come back as what they were, where the format has room for them
    if (in_array($format, ['wordpress', 'atom', 'rss'], true)) { continue; }
    $event = Find::kind('event', ['states' => ['public', 'draft']], $ada)->ideas(1); $event = reset($event);
    same("$format: time and place of the event", [$event->time ?? null, $event->spot['address'] ?? null, round($event->spot['latitude'] ?? 0, 1)], [['from' => 1800000000, 'to' => 1800010000], 'Via dei Fiori 12, Rome', 41.9]);
    $reply = Find::kind('comment', ['answers' => true], $ada)->ideas(1); $reply = reset($reply);
    same("$format: the answer stands under its post", [Text::plain((string) ($reply->text ?? '')), Idea::get($reply->parent ?? 0)?->kind], ['Thank you, Ben.', 'post']);
    $said = Find::kind('sentence', ['where' => [['said', 'is', 'what=roses']]], $ada)->ideas(1); $said = reset($said) ?: null;
    same("$format: what was filled in is known", [$said?->said['what'][0] ?? null, Idea::get((int) ($said?->said['3'][2] ?? 0))?->title], ['roses', 'Red']);
    $album = Idea::written('Summer');
    same("$format: the album holds its photos", array_map(static fn ($id) => Idea::get($id)->title, $album ? $album->held() : []), ['Yellow', 'White', 'Red']);
}
foreach ($GLOBALS['remove'] ?? [] as $path) { @unlink($path); }
exec('rm -rf ' . escapeshellarg($GLOBALS['old']));
echo "$checks checks, $failures failures in ", round(microtime(true) - $begun, 1), " s\n";
exit($failures ? 1 : 0);
