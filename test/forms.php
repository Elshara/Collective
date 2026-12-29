<?php
/**
 * Fills in every form there is and sends it, the way a browser without scripts does it: for each kind of idea and for each
 * action, in a network that has been set up from the package and is shown by PHP's own web server.
 *
 * For each kind: is there an entry for every question? Does what has been entered arrive? Does the form for changing it show
 * the same again, so that nothing changes if somebody only opens it and saves? Where one answer decides which others are
 * needed, every answer is tried.
 *
 * For each action with a form: somebody who may do it does it, with an idea that it fits.
 *
 *     php test/forms.php                     everything
 *     php test/forms.php video like          only some kinds or actions
 *     php test/forms.php --part=kinds        only the kinds, or with "actions" only the actions: both can run side by side
 *     php test/forms.php --part=kinds:1/2    every second way to make one of them; the others with "kinds:2/2"
 */
if (PHP_SAPI !== 'cli') { exit; }
error_reporting(E_ALL);
require __DIR__ . '/site/Visitor.php';
require __DIR__ . '/site/Place.php';

/** Somebody who writes something plausible into each entry of a form. */
final class Hand {
    /** Names of the files that can be sent, by what the entry accepts. */
    public array $files = [];
    /** Answers for some entries, name => value. */
    public array $knows = [];
    /** How many names have been made up: each can be used only once. */
    private int $names = 0;
    /** The address of an idea that can be chosen. */
    public string $idea = '';

    /** Returns what is sent for the form, name => value. $choices says which answer to take where there are several. */
    public function fill(Visitor $visitor, DOMElement $form, array $choices = []): array {
        $sent = [];
        $page = $visitor->document();
        // Answers that are only to be pressed
        if ($ways = array_map('strval', array_keys($visitor->ways()))) {
            $name = (string) $page->query('.//button[contains(@class, "way")]/@name', $form)->item(0)->nodeValue;
            $sent[$name] = (string) ($choices[$name] ?? $this->knows[$name] ?? (($ways[1] ?? '') === '' ? $ways[0] : $ways[1]));
        }
        foreach ($page->query('.//input | .//select | .//textarea', $form) as $entry) {
            $name = $entry->getAttribute('name');
            if ($name === '' || $entry->hasAttribute('disabled')) { continue; }
            $type = $entry->nodeName === 'input' ? strtolower($entry->getAttribute('type') ?: 'text') : $entry->nodeName;
            $base = preg_replace('/\[.*/', '', $name);
            $add = static function (mixed $value) use (&$sent, $name) { if (str_ends_with($name, '[]')) { $sent[$name][] = $value; } else { $sent[$name] = $value; } };
            if (array_key_exists($name, $this->knows)) { if ($this->knows[$name] !== null && ($type !== 'radio' && $type !== 'checkbox' || $entry->getAttribute('value') === $this->knows[$name])) { $add($this->knows[$name]); } continue; }
            if ($type === 'hidden') { $add($entry->getAttribute('value')); continue; }
            if (in_array($type, ['submit', 'button', 'reset', 'image'], true)) { continue; }
            if ($type === 'file') { $add($this->file($entry->getAttribute('accept'))); continue; }
            if ($type === 'radio') {
                if (isset($choices[$base]) ? $entry->getAttribute('value') === $choices[$base] : ! isset($sent[$name]) || $entry->hasAttribute('checked')) { $sent[$name] = $entry->getAttribute('value'); }
                continue;
            }
            if ($type === 'checkbox') { if (! isset($choices[$base]) || $choices[$base] === '1') { $add($entry->getAttribute('value') ?: 'on'); } continue; }
            if ($type === 'select') {
                $values = array_map(static fn ($option) => $option->getAttribute('value'), iterator_to_array($entry->getElementsByTagName('option')));
                $add($choices[$base] ?? (array_values(array_filter($values, static fn ($one) => $one !== ''))[1] ?? end($values)));
                continue;
            }
            $add($this->write($type, $this->kind($entry), $name, $entry));
        }
        return $sent;
    }

    /** Which type of field an entry belongs to: the class of what is around it says so. */
    private function kind(DOMElement $entry): string {
        for ($around = $entry->parentNode; $around instanceof DOMElement; $around = $around->parentNode) {
            if (preg_match('/(?:^|\s)field-([a-z]+)/', $around->getAttribute('class'), $match)) { return $match[1]; }
        }
        return 'line';
    }

    private function write(string $type, string $kind, string $name, DOMElement $entry): string {
        $part = preg_match('/\[(\w+)\]$/', $name, $match) ? $match[1] : '';
        $least = $entry->getAttribute('min'); $most = $entry->getAttribute('max');
        $text = match (true) {
            $type === 'email' => 'somebody@example.com',
            $type === 'url' && $kind === 'embed' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
            $type === 'url' => 'https://example.com/roses?a=1&b=2',
            $type === 'tel' => '+39 06 1234567',
            $type === 'password' => 'daisies and tulips',
            $type === 'date' => $most !== '' && $most < '2031' ? '1991-02-03' : '2031-05-04',
            $type === 'time' => '10:30',
            $type === 'datetime-local' => $part === 'to' ? '2031-05-04T12:00' : '2031-05-04T10:00',
            $type === 'range' => $most !== '' ? $most : '100',
            $type === 'number' => (string) max((float) ($least === '' ? 0 : $least), min((float) ($most === '' ? 3 : $most), 3)),
            $kind === 'rich' => '<p>Roses &amp; <b>thorns</b></p>',
            $kind === 'embed' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
            $kind === 'spot' => ['latitude' => '41.9', 'longitude' => '12.5'][$part] ?? 'Via dei Fiori 12, Rome',
            $kind === 'money' => '12.50',
            $kind === 'colour' => '#2f6f4e',
            $kind === 'tags' => 'roses, how to',
            $kind === 'people', $kind === 'person' => '@ben',
            $kind === 'idea', $kind === 'ideas' => $this->idea,
            $kind === 'name' => 'some-name-' . ++$this->names,
            $kind === 'icon' => 'leaf',
            $kind === 'entry' => 'page:search',
            $kind === 'keys' => 'Alt+Shift+G',
            $kind === 'emoji' => '🌹',
            $kind === 'duration' => '1:30',
            $kind === 'formula' => '2 + 3',
            $kind === 'place' => '',
            $kind === 'steps', $kind === 'trigger', $kind === 'blocks' => '{"a":1}',
            $part === 'field' && str_contains($name, '[when]') => 'Roses & <thorns> "title"',
            $kind === 'language' => 'it',
            $part === 'address' => '/photos',
            $type === 'textarea' => "Red & <white>\nYellow \"ones\"",
            default => 'Roses & <thorns> "' . ($part ?: preg_replace('/\W.*/', '', $name)) . '"',
        };
        $limit = (int) $entry->getAttribute('maxlength');
        return $limit > 0 ? mb_substr($text, 0, $limit) : $text;
    }

    private function file(string $accept): CURLFile {
        foreach ($this->files as $type => $path) { if ($accept === '' || str_contains($accept, $type)) { return new CURLFile($path, '', basename($path)); } }
        return new CURLFile(end($this->files), '', basename(end($this->files)));
    }
}

/** A PNG, a sound, a video and a text, as small as they can be. */
function files_in(string $folder): array {
    mkdir($folder);
    copy(Collective\picture(320, 200), "$folder/roses.png");
    file_put_contents("$folder/song.wav", 'RIFF' . pack('V', 36 + 8000) . 'WAVEfmt ' . pack('VvvVVvv', 16, 1, 1, 8000, 8000, 1, 8) . 'data' . pack('V', 8000) . str_repeat("\x80", 8000));
    file_put_contents("$folder/clip.mp4", pack('N', 24) . 'ftypisom' . pack('N', 512) . 'isommp42' . pack('N', 8) . 'free' . pack('N', 16) . 'mdat' . str_repeat("\0", 8));
    file_put_contents("$folder/notes.txt", "Roses\n");
    return ['image' => "$folder/roses.png", 'audio' => "$folder/song.wav", 'video' => "$folder/clip.mp4", 'text' => "$folder/notes.txt"];
}

$place = new Place();
[$code, $said] = $place->run(['install.php', '--name=Garden Friends', '--owner=Olivia', '--email=olivia@example.com', '--password=violets and roses', "--url=$place->url"]);
if ($code) { echo $said; exit(1); }
putenv("COLLECTIVE_CONFIG=$place->folder/private/config.php");
putenv("COLLECTIVE_FILES=$place->folder/files");
$directory = "$place->folder/private";
$_SERVER = ['HTTP_HOST' => substr($place->url, 7), 'REQUEST_URI' => '/', 'REMOTE_ADDR' => '127.0.0.1', 'REQUEST_METHOD' => 'GET'] + $_SERVER;
require dirname(__DIR__) . '/runtime/bootstrap.php';
require dirname(__DIR__) . '/collective/start.php';
require __DIR__ . '/makers.php';
require __DIR__ . '/world.php';
Collective_Request::prepare();
Collective_Config::save(['mail' => ['transport' => 'log', 'per_hour' => 10000]]);
// Everyone can see the examples. Whatever is made after them says for itself who can see it, as in a network that has just begun
Collective\Setting::set('privacy', 'everyone');
$world = Collective\world();
Collective\Setting::set('privacy', null);
$world['draft']->set(['audience' => 'everyone'])->save();
Collective\Setting::set('kinds', array_map(static fn () => true, array_filter(Collective\Kinds::all(), static fn ($kind) => in_array($kind->group, ['content', 'moment'], true))));
Collective\Setting::set('joining', 'everyone');
$place->isSteady = true;
$place->serve();

$part = array_values(array_filter(array_map(static fn ($one) => str_starts_with($one, '--part=') ? substr($one, 7) : '', $argv)))[0] ?? '';
[$part, $share, $shares] = preg_match('~^(\w+):(\d+)/(\d+)$~D', $part, $match) ? [$match[1], (int) $match[2], (int) $match[3]] : [$part, 1, 1];
$wanted = array_values(array_filter(array_slice($argv, 1), static fn ($one) => ! str_starts_with($one, '--')));
$checks = 0;
$problems = [];
$hand = new Hand();
$hand->files = files_in("$place->folder/private/samples");
$hand->idea = $world['product']->url();

/** Somebody whose browser is signed in. */
$visitors = [];
$as = static function (string $name) use (&$visitors, $place): Visitor {
    if (! isset($visitors[$name])) {
        $visitors[$name] = new Visitor(ucfirst($name), $place->url);
        $visitors[$name]->open(Collective\Account::key('come in', $name, '/sign-in/link', 600))->submit('come_in');
    }
    return $visitors[$name];
};
$wrong = static function (string $what, string $problem) use (&$problems) { $problems[] = "$what: $problem"; };
$told = static fn (Visitor $visitor) => implode(' · ', array_unique(array_map(static fn ($one) => trim($one->parentNode->getElementsByTagName('label')->item(0)?->textContent . ' ' . $one->textContent), array_filter($visitor->find('//*[contains(concat(" ", @class, " "), " problem ")]'))))) ?: Visitor::excerpt($visitor->text(), 300);
/** Forgets what this process has remembered, because the other one has changed it. */
$fresh = static function (): void { Collective\Job::begin(null); };
$values = static fn (Collective\Idea $idea) => array_diff_key(array_intersect_key($idea->row(), ['title' => 0, 'text' => 0, 'summary' => 0, 'name' => 0, 'place' => 0, 'audience' => 0, 'language' => 0, 'state' => 0, 'ends' => 0, 'taken' => 0]) + $idea->data, ['edited' => 0]);

// Some kinds are only made inside of others
$places = ['course' => $world['course'], 'project' => Collective\make('project', ['title' => 'A pond', 'text' => ''])];

// A kind that somebody has made, with one field of every type there is. It is filled in below like all the others.
if ($part !== 'actions' && $share === 1 && (! $wanted || in_array('own', $wanted, true))) try {
    $olivia = $as('olivia');
    $olivia->open('/do/publish?kind=kind');
    $hand->knows = ['title' => 'Own', 'plural' => 'Owns', 'name' => 'own'];
    $rows = [];
    $count = 0;
    foreach (array_merge(...array_values(Collective\Field::types())) as $type => $title) {
        $row = ['title' => "$title!", 'type' => $type] + match (true) {
            in_array($type, ['choice', 'choices', 'pick'], true) => ['options' => "s = Small\nl = Large\nSomething else"],
            $type === 'formula' => ['formula' => '{number} * 2'],
            in_array($type, ['rows', 'group'], true) => ['fields][0][title' => 'What', 'fields][1][title' => 'How many', 'fields][1][type' => 'number', 'fields][2][title' => 'Which', 'fields][2][type' => 'choice', 'fields][2][options' => "One\nOther"],
            default => [],
        };
        foreach ($row as $fact => $value) { $rows["fields[$count][$fact]"] = $value; }
        $count++;
    }
    $olivia->walk(static function (string $step) use ($olivia, $hand, $rows): ?array {
        // With scripts, there can be as many rows as somebody wants
        if ($step === 'fields') { return array_filter($olivia->data('_step'), static fn ($name) => $name[0] === '_' || in_array($name, ['walk', 'about'], true), ARRAY_FILTER_USE_KEY) + $rows; }
        return in_array($step, ['title', 'plural', 'name'], true) ? $hand->fill($olivia, $olivia->question()) : null;
    });
    $checks++;
    if ($olivia->status !== 200) { $wrong('own', "a kind with every type of field cannot be made: status $olivia->status: " . $told($olivia)); }
    $fresh();
    $made = Collective\Idea::called('kind', 'own');
    $checks++;
    if (count((array) $made?->fields) !== $count) { $wrong('own', count((array) $made?->fields) . " of $count fields have arrived"); }
} catch (Throwable $e) { $wrong('own', get_class($e) . ' ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine()); }

// Every kind that somebody can post ------------------------------------------------------------------------------------------------
$turn = 0;
foreach ($part === 'actions' ? [] : Collective\Kinds::all() as $name => $kind) {
    if ($name === 'any' || $kind->group === 'building' && ! ($kind->facts['on'] ?? true) || $wanted && ! in_array($name, $wanted, true) || in_array($kind->group, ['inner', 'people'], true) && $name !== 'space') { continue; }
    $in = $kind->places ? $places[$kind->places[0]] : null;
    $address = "/do/publish?kind=$name" . ($in ? "&place=$in->id" : '');
    $olivia = $as('olivia');
    try {
        // Where one answer decides about others, every one is tried
        Collective\Person::current(Collective\olivia());
        $asked = Collective\Field::askedIn($name, $in);
        $steers = [];
        foreach ($asked as $field) { foreach ((array) $field->when as $condition) { if (isset($asked[$condition[0] ?? ''])) { $steers[$condition[0]] = [...$steers[$condition[0]] ?? [], ...array_map('strval', (array) ($condition[2] ?? []))]; } } }
        $ways = [[]];
        foreach ($steers as $steer => $named) {
            $options = $asked[$steer]->type()->is('yes') ? ['1', ''] : ($asked[$steer]->type()->can('options') ? array_map('strval', array_values(array_filter(array_keys($asked[$steer]->options()), static fn ($one) => $one !== ''))) : []);
            // Of very many answers, those on which something depends, and two others
            if (count($options) > 12) { $options = array_values(array_unique([...array_intersect($options, $named), ...array_slice($options, 0, 2)])); }
            if ($options) { $ways = array_merge(...array_map(static fn ($way) => $asked[$steer]->applies($way) ? array_map(static fn ($option) => $way + [$steer => $option], $options) : [$way], $ways)); }
        }
        // What is asked again for each of these answers: what decides, what depends on it, and what has to be there
        $matters = array_filter($asked, static fn ($field) => isset($steers[$field->name]) || $field->when || $field->required || $field->needs);
        foreach ($ways as $n => $way) {
            if ($name !== 'own' && ++$turn % $shares !== $share % $shares) { continue; }
            $title = $name . ($way ? ' (' . implode(', ', array_map(static fn ($key, $value) => "$key $value", array_keys($way), $way)) . ')' : '');
            $hand->knows = ['kind' => $name, 'about_idea' => $world['product']->url(), 'name' => "some-$name-$n"];
            $olivia->open($address, null);
            if ($olivia->status !== 200) { $wrong($title, "the wizard has the status $olivia->status: " . $told($olivia)); break; }
            $before = (int) Collective\Db::value('SELECT MAX(id) FROM {idea} WHERE kind = ?', [$name]);
            $sent = $olivia->walk(static function (string $step) use ($olivia, $hand, $way, $n, $matters, $wrong, $title): ?array {
                if ($olivia->find('//*[@data-new]//*[@required]')) { $wrong($title, "an empty row would keep a browser from sending “{$step}”"); }
                // What makes no difference is left out, if the wizard asks it all the same
                if ($n && ! isset($matters[$step]) && $olivia->find('//form[contains(concat(" ", @class, " "), " ask ")]//button[@name="_empty"]')) { return ['_empty' => '1']; }
                return $n && ! isset($matters[$step]) && ! $olivia->ways() ? null : $hand->fill($olivia, $olivia->question(), $way);
            });
            $checks++;
            if (getenv('SHOW')) { echo $title, ' ', $olivia->status, ' ', implode(', ', array_keys($sent)), "\n"; }
            if ($olivia->status !== 200) { $wrong($title, "sending “" . array_key_last($sent) . "” leads to the status $olivia->status: " . $told($olivia)); continue; }
            $fresh();
            // The first one that is new: a page that gets its first part turns its own text into one as well
            $id = (int) Collective\Db::value('SELECT MIN(id) FROM {idea} WHERE kind = ? AND id > ?', [$name, $before]);
            if (! $id) { $wrong($title, "nothing has been made at $olivia->url: " . $told($olivia)); continue; }
            $idea = Collective\Idea::get($id);
            if ($idea->state === 'draft') { $wrong($title, "it is still a draft at $olivia->url: " . $told($olivia)); }
            // Has everything been asked, and arrived, that applies?
            Collective\Person::current(Collective\olivia());
            foreach ($n ? $matters : $asked as $field) {
                $checks++;
                if ($field->computed || ! $field->applies($values($idea) + $way)) { continue; }
                if (! isset($sent[$field->name])) { $wrong($title, "nothing asks for “{$field->name}” ({$field->type()->name})"); continue; }
                if (in_array($field->name, ['place', 'audience'], true)) { continue; }
                $value = $idea->{$field->name};
                $has = array_filter($sent[$field->name], static fn ($one, $key) => $one !== '' && $one !== [] && $key[0] !== '_' && ! in_array($key, ['about', 'walk', 'kind', 'go', 'here'], true) && ! str_ends_with((string) $key, '_format'), ARRAY_FILTER_USE_BOTH);
                if (($value === null || $value === '' || $value === []) && $has) { $wrong($title, "“{$field->name}” ({$field->type()->name}) has not arrived, although it was sent: " . mb_strimwidth(json_encode($has, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 0, 200, '…')); }
            }
            // Only looking and saying the same again changes nothing
            $was = $values($idea);
            foreach (array_keys($sent) as $step) {
                $olivia->open("/do/edit?about=$id&step=$step", null);
                $checks++;
                if ($olivia->status !== 200) { $wrong($title, "the question “{$step}” has the status $olivia->status afterwards: " . $told($olivia)); continue; }
                if (! ($form = $olivia->question()) || $olivia->data('_step')['_step'] !== $step) {
                    if ($asked[$step]->applies($was + $way)) { $wrong($title, "“{$step}” cannot be changed afterwards"); }
                    continue;
                }
                $ways_now = $olivia->ways();
                if ($ways_now && ! in_array(true, $ways_now, true)) { continue; } // nothing has been chosen
                $olivia->post($form->getAttribute('action'), Visitor::flat($olivia->data('_step') + ($ways_now ? [$step => (string) array_search(true, $ways_now, true)] : [])), null);
                if ($olivia->status !== 200) {
                    // An answer that is empty cannot be said again
                    if (! in_array($was[$step] ?? null, [null, '', [], false], true)) { $wrong($title, "saying “{$step}” again leads to the status $olivia->status: " . $told($olivia)); }
                }
            }
            $fresh();
            $is = $values(Collective\Idea::get($id));
            foreach ($was + $is as $key => $value) {
                // What holds as long as nobody says anything is the same as saying it
                $usual = ($asked[$key] ?? null)?->default;
                if (($was[$key] ?? $usual) == ($is[$key] ?? $usual)) { continue; }
                // What is the same at the beginning says nothing about what is different
                [$one, $two] = array_map(static fn ($of) => json_encode($of[$key] ?? null, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), [$was, $is]);
                for ($same = 0; $same < min(strlen($one), strlen($two)) && $one[$same] === $two[$same]; $same++);
                [$one, $two] = array_map(static fn ($text) => ($same > 60 ? '… ' : '') . mb_strimwidth(mb_strcut($text, max(0, $same - 60)), 0, 160, '…'), [$one, $two]);
                $wrong($title, "only looking has changed “{$key}” from $one to $two");
            }
        }
    } catch (Throwable $e) { $wrong($name, get_class($e) . ' ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine()); }
}

// Every action that somebody can do -----------------------------------------------------------------------------------------------
$people = ['ada' => Collective\ada(), 'ben' => Collective\ben(), 'cora' => Collective\cora(), 'olivia' => Collective\olivia()];
$one = static fn (string $kind, array $values, string $name) => Collective\make($kind, $values + ['text' => '<p>Roses</p>'], $people[$name])->id;
$pictures = static fn (string $name) => (int) Collective\Db::value('SELECT id FROM {idea} WHERE kind = ? AND person = ? AND state = ?', ['photo', $people[$name]->id, 'public']);
foreach (['ada', 'ben', 'cora'] as $name) { Collective\Db::update('account', ['password' => password_hash('daisies and tulips', PASSWORD_DEFAULT)], ['screen_name' => $name]); }
Collective\person_called('dina');
Collective\person_called('emil');
Collective\person_called('fumi');
/** Somebody has asked to join a space of Ada. */
$asks = static function (string $name) use ($one, $people): int {
    $space = $one('space', ['title' => "For $name", 'name' => "for-$name", 'joining' => 'ask'], 'ada');
    Collective\Link::add(Collective\Person::of($name)->id, 'asks', $space);
    return $space;
};
$sheet = static function () use ($place): string { static $n = 0; file_put_contents($path = "$place->folder/private/samples/plants" . ++$n . '.csv', "Title,Text\nMoss,Green\nFern,Shade\n"); return $path; };
// What a test has to arrange first, or to know: name of the action => [person, about, values, address of the page with the form]
$cases = [
    'accept' => static fn () => ['ada', Collective\Person::of('dina')->id, ['place' => (string) $asks('dina')]],
    'refuse' => static fn () => ['ada', Collective\Person::of('emil')->id, ['place' => (string) $asks('emil')]],
    'appoint' => static fn () => ['ada', $people['ben']->id, ['place' => (string) $world['space']->id]],
    'appoint_member' => static fn () => ['ada', 0, ['person' => '@ben'], '/do/appoint_member?place=' . $world['space']->id],
    'approve' => static fn () => ['cora', $one('post', ['title' => 'Let me in', 'state' => 'waiting'], 'ben'), []],
    'readmit' => static function () { $dina = Collective\Person::of('dina'); $dina->state = 'hidden'; $dina->save(); return ['cora', $dina->id, []]; },
    'accept_invitation' => static fn () => ['emil', 0, [], parse_url(Collective\Invitation::make($people['ada'], $world['space']), PHP_URL_PATH)],
    'begin_second' => static fn () => ['cora', 0, ['code' => static fn (Visitor $visitor) => Collective\Second::code(preg_match('/[?&]secret=([A-Z2-7]+)/', $visitor->body, $match) ? $match[1] : '', time())], '/settings/second'],
    'change_email' => static fn () => ['ada', 0, ['email' => 'ada.lovelace@example.com']],
    'shape_question' => static fn () => ['cora', 0, ['type' => 'number', 'ask' => 'How many are there?'], '/do/shape_question?kind=post'],
    'drop_question' => static fn () => ['cora', 0, ['kind' => 'photo', 'question' => 'spot']],
    'check' => static fn () => ['ben', $one('quiz', ['title' => 'Plants', 'quiz' => [['question' => 'What is green?', 'answers' => ['*Moss', 'Milk']]]], 'ada'), []],
    'erase' => static fn () => ['ada', $one('post', ['title' => 'Thrown away', 'state' => 'deleted'], 'ada'), []],
    'forget_password' => static fn () => ['guest', 0, ['name' => 'ben']],
    'import' => static fn () => ['ada', 0, ['web' => '', 'upload_files[]' => new CURLFile($sheet(), 'text/csv', 'plants.csv')]],
    'begin_import' => static function () use ($people, $sheet) { $import = Collective\Idea::make('import', [], $people['ada'])->save(); $import->bring([[$sheet(), 'plants.csv']])->look(); return ['ada', $import->id, []]; },
    'undo_import' => static function () { $import = Collective\Idea::get((int) Collective\Db::value('SELECT MAX(id) FROM {idea} WHERE kind = ?', ['import'])); for ($i = 0; $i < 20 && $import->stage === 'running'; $i++) { $import->work(5); } return ['ada', $import->id, []]; },
    'move' => static fn () => ['ada', $one('post', ['title' => 'On its way'], 'ada'), ['place' => $world['space']->url()]],
    'only' => static fn () => ['ada', 0, [], '/do/only?of=' . rawurlencode('/discover')],
    'several' => static fn () => ['ada', 0, ['what' => 'tag'], '/do/several?of=' . rawurlencode((string) parse_url($people['ada']->url(), PHP_URL_PATH))],
    'set_view' => static fn () => ['ada', 0, [], '/do/set_view?of=' . rawurlencode('/discover')],
    'invite_friends' => static fn () => ['ada', 0, ['emails' => "gwen@example.com, Hugo <hugo@example.com>"]],
    'make_key' => static fn () => ['ada', 0, ['places' => (string) $world['space']->id]],
    'take_back_key' => static function () use ($people) { Collective\Pass::make($people['ada'], 'Old phone'); return ['ada', 0, [], '/do/take_back_key?key=' . Collective\Pass::of($people['ada'])[0]->id]; },
    'merge' => static fn () => ['ada', $one('note', ['title' => 'First half'], 'ada') . ',' . $one('note', ['title' => 'Second half'], 'ada'), []],
    'new_password' => static fn () => ['guest', 0, [], Collective\Account::key('new password', 'fumi', '/password', 600)],
    'set_rules' => static fn () => ['olivia', 0, []],
    'set_space_rules' => static fn () => ['ada', $world['space']->id, []],
    'share_to' => static fn () => ['ada', $world['article']->id, ['server' => 'mastodon.example'], '/do/share_to?outlet=mastodon&about=' . $world['article']->id],
    'sign_in' => static fn () => ['guest', 0, ['name' => 'ben']],
    'sign_up' => static fn () => ['guest', 0, ['email' => 'iris@example.com', 'website_url' => static function () { sleep(4); return ''; }], '/sign-up'], // nobody is faster than that
    'solved' => static fn () => ['ben', $one('comment', ['parent' => $one('question', ['title' => 'How deep?'], 'ben'), 'text' => '<p>Two spades.</p>'], 'ada'), []],
    'split' => static function () use ($one, $people) { $topic = $one('topic', ['title' => 'Slugs and snails'], 'ben'); return ['cora', $one('comment', ['parent' => $topic, 'text' => '<p>Slugs!</p>'], 'ada') . ',' . $one('comment', ['parent' => $topic, 'text' => '<p>Snails!</p>'], 'ben'), []]; },
    // Only formats that are not there yet are offered, and this one may have come with the first part
    'switch_kind' => static function () { Collective\Action::run('switch_kind', null, ['kind' => ['faq'], 'state' => 'off'], Collective\cora()); return ['cora', 0, ['kind' => 'faq']]; },
    'undo' => static function () use ($one, $people) { $id = $one('article', ['title' => 'Before'], 'ben'); Collective\Person::current($people['ben']); Collective\Action::run('tag', Collective\Idea::get($id), ['add' => ['after']]); return ['ben', 0, [], '/do/undo?step=' . (int) Collective\Db::value('SELECT MAX(id) FROM {history} WHERE idea = ?', [$id])]; },
    'give' => static fn () => ['ada', $one('note', ['title' => 'For Ben'], 'ada'), ['person' => '@ben']],
    'suspend' => static fn () => ['cora', Collective\person_called('gwen')->id, []],
    'delete_account' => static function () { Collective\Db::update('account', ['password' => password_hash('daisies and tulips', PASSWORD_DEFAULT)], ['screen_name' => 'fumi']); return ['fumi', 0, []]; },
];
// These need a browser with notices, a file that a script has sent, a certificate or a mail server; or the test uses them itself
$elsewhere = ['add_device', 'try_device', 'remove_device', 'add_file', 'secure', 'update', 'set_mail', 'come_in', 'enter_code'];
$last = ['', 'delete', 'erase', 'suspend', 'leave', 'sign_out_others', 'sign_out', 'delete_account'];
$actions = array_filter(Collective\Actions::all(), static fn ($action) => $action->name !== 'any' && ($action->can('do') || $action->relation));
uasort($actions, static fn ($a, $b) => array_search($a->name, $last, true) <=> array_search($b->name, $last, true) ?: $a->order <=> $b->order);
foreach ($part === 'kinds' ? [] : $actions as $name => $action) {
    if ($wanted ? ! in_array($name, $wanted, true) : in_array($name, $elsewhere, true)) { continue; }
    try {
        $fresh();
        [$who, $about, $knows, $address] = (isset($cases[$name]) ? $cases[$name]() : [null, null, []]) + [3 => ''];
        Collective\Person::current(null);
        if ($who === null) {
            // The first who may do it, with the first idea that it fits
            foreach ($people as $of => $person) {
                Collective\Person::current(Collective\Person::of($of));
                if ($action->on === 'nothing' || $action->on === 'kind') { if (Collective\Person::current()->may($name)) { $who = $of; $about = 0; break; } continue; }
                foreach (Collective\Db::column('SELECT id FROM {idea} ORDER BY id') as $id) { if (Collective\Action::fits($action, Collective\Idea::get((int) $id), Collective\Person::current())) { $who = $of; $about = (int) $id; break 2; } }
            }
            Collective\Person::current(null);
        }
        if ($who === null) { $wrong("“{$name}”", 'nobody can do it with anything'); continue; }
        $visitor = $who === 'guest' ? new Visitor('Guest', $place->url) : $as($who);
        $visitor->open($address ?: "/do/$name" . ($about ? "?about=$about" : ''), null);
        $checks++;
        if ($visitor->status !== 200) { $wrong("“{$name}” as $who about $about", "the form has the status $visitor->status: " . $told($visitor)); continue; }
        $hand->knows = array_map(static fn ($value) => $value instanceof Closure ? $value($visitor) : $value, $knows);
        $isAsked = $visitor->question() || $visitor->find('//form[contains(@class, "ask-done")]') || $visitor->steps() && ! $visitor->find('//form[@action="/do/' . $name . '"]');
        if ($isAsked) {
            $said = '';
            $sent = $visitor->walk(static function (string $step) use ($visitor, $hand, &$said): ?array {
                $said = $step;
                $entries = $hand->fill($visitor, $visitor->question());
                // Whoever has nothing to say to it says so
                $isSaid = (bool) array_filter($entries, static fn ($one, $key) => preg_match('/^(upload_)?' . preg_quote($step, '/') . '($|\[)/', (string) $key) && $one !== '' && $one !== [], ARRAY_FILTER_USE_BOTH);
                return $isSaid ? $entries : ($visitor->find('//button[@name="_empty"]') ? ['_empty' => '1'] : null);
            }, ['Accept: application/json']);
            $checks += count($sent);
            if (getenv('SHOW')) { echo $name, ' ', $who, ' ', $visitor->status, ' ', $visitor->url, ' ', implode(', ', array_keys($sent)), "\n"; }
            if ($visitor->status !== 200) { $wrong("“{$name}” as $who about $about", "saying “{$said}” leads to the status $visitor->status: " . ($visitor->body[0] === '{' ? mb_strimwidth($visitor->body, 0, 400, '…') : $told($visitor))); continue; }
            // Where each answer counts at once, there is no last button
            if ($visitor->body[0] !== '{') { if (! $sent || $visitor->find('//form[contains(@class, "ask-done")]')) { $wrong("“{$name}” as $who about $about", "it does not come to an end at $visitor->url: " . $told($visitor)); } continue; }
        } else {
            $form = $visitor->form("/do/$name");
            // The page itself needs some words; a field with the same name would lose its value
            $entries = [];
            foreach ($visitor->document()->query('.//input[not(@type="radio")] | .//select | .//textarea', $form) as $entry) { if (($key = $entry->getAttribute('name')) !== '' && ! str_ends_with($key, '[]') && ! ($entry->getAttribute('type') === 'checkbox' && isset($entries[$key]))) { if (isset($entries[$key])) { $wrong("“{$name}”", "two entries of the form are called “{$key}”"); } $entries[$key] = true; } }
            $visitor->post("/do/$name", Visitor::flat($hand->fill($visitor, $form)), null, ['Accept: application/json']);
        }
        $checks++;
        $answer = json_decode($visitor->body, true);
        if (getenv('SHOW')) { echo $name, ' ', $who, ' ', $about, ' ', $visitor->status, ' ', mb_strimwidth($visitor->body, 0, 300, '…'), "\n"; }
        if ($visitor->status !== 200 || empty($answer['ok'])) { $wrong("“{$name}” as $who about $about", "status $visitor->status, " . mb_strimwidth(json_encode(array_intersect_key((array) $answer, ['refused' => 0, 'problems' => 0, 'message' => 0]), JSON_UNESCAPED_UNICODE) . ($answer === null ? $visitor->body : ''), 0, 400, '…')); }
    } catch (Throwable $e) { $wrong("“{$name}”", get_class($e) . ' ' . mb_strimwidth($e->getMessage(), 0, 500, '…') . ' @ ' . basename($e->getFile()) . ':' . $e->getLine()); }
}

if ($place->errors() !== '') { $wrong('error.log', Visitor::excerpt($place->errors(), 3000)); }
foreach ($problems as $problem) { echo "FAILED $problem\n"; }
printf("%d checks, %d problems in %.1f s\n", $checks, count($problems), microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']);
exit($problems ? 1 : 0);
