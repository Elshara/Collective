<?php
/**
 * Follows every example from the first step to the last, the way a browser without scripts does it, in a network that has just been set up. All of them come to
 * stand side by side in the same network, so none may get in the way of another.
 *
 * With "suggested", whoever follows takes everything that is suggested for a step with one press; with "asked", they go through every question and press only
 * "Next", so each answer that is suggested has to be there already. Only who can see it is never suggested: they say "everyone". In the end, everything is
 * ticked off, a visitor sees the page that has been built, and nobody is led to something that does not exist.
 *
 *     php test/examples.php                     both ways
 *     php test/examples.php --part=suggested    only one of them: they can run side by side
 *     php test/examples.php forum blog          only some examples
 */
if (PHP_SAPI !== 'cli') { exit; }
error_reporting(E_ALL);
require __DIR__ . '/site/Visitor.php';
require __DIR__ . '/site/Place.php';

$part = array_values(array_filter(array_map(static fn ($one) => str_starts_with($one, '--part=') ? substr($one, 7) : '', $argv)))[0] ?? '';
$wanted = array_values(array_filter(array_slice($argv, 1), static fn ($one) => ! str_starts_with($one, '--')));
if ($part === '') { // each way in a network of its own
    $bad = 0;
    foreach (['suggested', 'asked'] as $one) { passthru(PHP_BINARY . ' ' . escapeshellarg(__FILE__) . " --part=$one " . implode(' ', array_map('escapeshellarg', $wanted)), $code); $bad += $code; }
    exit($bad ? 1 : 0);
}

$place = new Place();
[$code, $said] = $place->run(['install.php', '--name=Garden Friends', '--owner=Olivia', '--email=olivia@example.com', '--password=violets and roses', "--url=$place->url"]);
if ($code) { echo $said; exit(1); }
putenv("COLLECTIVE_CONFIG=$place->folder/private/config.php");
putenv("COLLECTIVE_FILES=$place->folder/files");
$_SERVER = ['HTTP_HOST' => substr($place->url, 7), 'REQUEST_URI' => '/', 'REMOTE_ADDR' => '127.0.0.1', 'REQUEST_METHOD' => 'GET'] + $_SERVER;
require dirname(__DIR__) . '/runtime/bootstrap.php';
require dirname(__DIR__) . '/collective/start.php';
Collective_Request::prepare();
$place->isSteady = true;
$place->serve();

$checks = 0;
$problems = [];
/** The same in any order, as far as the order does not matter. A new place can also be the one that a format has already. */
$even = static function (mixed $value) use (&$even): mixed { if (! is_array($value)) { return is_scalar($value) ? preg_replace('/^new_/', '', (string) $value) : $value; } if (! array_is_list($value)) { ksort($value); } return array_map($even, $value); };
$wrong = static function (string $what, string $problem) use (&$problems) { $problems[] = "$what: $problem"; };
$olivia = new Visitor('Olivia', $place->url);
$olivia->open(Collective\Account::key('come in', 'olivia', '/sign-in/link', 600))->submit('come_in');
$guest = new Visitor('Visitor', $place->url);

foreach (Collective\Examples::all() as $name => $example) {
    if ($wanted && ! in_array($name, $wanted, true)) { continue; }
    try {
        $olivia->open("/examples/$name");
        $steps = count($olivia->find('//ol[contains(@class, "example-steps")]/li'));
        $begin = $olivia->find('//a[contains(@class, "main-button") and contains(@href, "example=")]')[0] ?? null;
        $checks++;
        if (! $begin || ! $steps) { $wrong($name, 'there is no first step to begin with'); continue; }
        $olivia->open($begin->getAttribute('href'));
        $seen = [];
        for ($i = 0; $i < 150; $i++) {
            // Before the first question, it is explained. There, everything can be taken as well
            if ($part === 'suggested' && $olivia->find('//div[@class="begin"]//button[@name="_suggested"]')) {
                $checks++;
                $olivia->submit('_suggested', [], null, '_suggested=1');
                if ($olivia->status !== 200) { $wrong($name, "taking everything at once answers with $olivia->status: " . Visitor::excerpt($olivia->text(), 400)); break; }
                continue;
            }
            if (! ($form = $olivia->start()->question())) {
                // A step whose questions are all answered waits for the last press
                if (! $olivia->find('//form[contains(@class, "ask-done")]')) { break; }
                $olivia->submit('ask-done', [], null);
                if ($olivia->status !== 200) { $wrong($name, "the last button answers with $olivia->status: " . Visitor::excerpt($olivia->text(), 400)); break; }
                continue;
            }
            $known = $olivia->data('_step');
            $question = "$olivia->url $known[_step]";
            $checks++;
            if (isset($seen[$question])) { $wrong($name, "it asks the same again: “{$known['_step']}” at $olivia->url"); break; }
            $seen[$question] = true;
            $all = $part === 'suggested' ? $olivia->find('//button[@name="_suggested"]') : [];
            // Where answers are buttons, the one that is suggested comes first and says so
            $answer = $olivia->find('//form[contains(concat(" ", @class, " "), " ask ")]//button[@data-first]');
            // Who can see it is never suggested
            $entries = match (true) { in_array($known['_step'], ['audience', 'sees'], true) && ! $answer => [$known['_step'] => 'everyone'], (bool) $all => ['_suggested' => '1'], (bool) $answer => [$answer[0]->getAttribute('name') => $answer[0]->getAttribute('value')], default => [] };
            $olivia->post($form->getAttribute('action'), $entries + $known, null);
            if ($olivia->status !== 200) { $wrong($name, "“{$known['_step']}” answers with $olivia->status: " . Visitor::excerpt($olivia->text(), 400)); break; }
        }
        $goes = (string) parse_url($olivia->url, PHP_URL_PATH);
        // Back at the example, every step is ticked off
        $olivia->open("/examples/$name");
        $done = count($olivia->find('//ol[contains(@class, "example-steps")]/li[@class="is-done"]'));
        $checks++;
        if ($done !== $steps) { $wrong($name, "$done of $steps steps are done; it ended at $goes after " . count($seen) . ' questions'); }
        // Every answer that was suggested has arrived
        Collective\Job::begin(null);
        foreach (Collective\Example::steps($example, Collective\Person::of('olivia')) as $step) {
            $made = is_int($step['made']) ? Collective\Idea::get($step['made']) : null;
            if (! $made) { continue; }
            // What works like an event brings its own questions along. What a page says becomes a part of it as soon as something else stands there
            $is = match (true) {
                $step['do'] === 'shape' => ['parts' => ($step['with']['like'] ?? '') === 'event' ? $step['with']['parts'] : array_values(array_map(static fn ($field) => empty($field['base']) ? "new_$field[type]" : $field['name'], array_slice((array) $made->fields, 1, count($step['with']['parts']))))],
                $made->kind === 'page' && $made->text === '' => ['text' => (string) array_values(array_filter($made->standing(Collective\Person::of('olivia')), static fn ($one) => $one->kind === 'text'))[0]?->text],
                default => [] };
            foreach ($step['with'] as $what => $value) {
                if ($step['do'] === 'shape' && $what !== 'parts') { continue; }
                $checks++;
                if ($even($is[$what] ?? $made->$what) != $even($value)) { $wrong($name, "“{$step['title']}” has not kept “{$what}” as suggested, but as " . mb_strimwidth(json_encode($is[$what] ?? $made->$what, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 0, 300, '…')); }
            }
        }
        if (str_starts_with($goes, '/pages/')) {
            $guest->open($goes, null);
            $checks++;
            if (! in_array($guest->status, [200, 401], true)) { $wrong($name, "a visitor gets $guest->status at $goes"); }
        }
        if (getenv('SHOW')) { echo "$name: ", count($seen), " questions, ends at $goes\n"; }
    } catch (Throwable $e) { $wrong($name, get_class($e) . ' ' . mb_strimwidth($e->getMessage(), 0, 500, '…') . ' @ ' . basename($e->getFile()) . ':' . $e->getLine()); }
}

if ($place->errors() !== '') { $wrong('error.log', Visitor::excerpt($place->errors(), 3000)); }
foreach ($problems as $problem) { echo "FAILED $problem\n"; }
printf("%d checks, %d problems in %.1f s\n", $checks, count($problems), microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']);
exit($problems ? 1 : 0);
