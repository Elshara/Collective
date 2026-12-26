<?php
namespace Collective;

/**
 * Sets up the network in a terminal, with the same questions as the page in the browser. Whatever stands behind the command
 * is not asked any more; if everything is there, nobody has to be watching. Returns 0 if it has worked.
 *
 *     [$in, $out] = [fopen('php://memory', 'r+'), fopen('php://memory', 'r+')];
 *     Install::terminal(['--help'], $in, $out)  →  0
 *     rewind($out); $text = stream_get_contents($out);
 *     [str_contains($text, 'php install.php'), str_contains($text, '--email'), str_contains($text, 'Name of the network')]  →  [true, true, true]
 *     Install::terminal(['--name', 'Gardeners', '--colour'], $in, $out)  →  1
 *
 * If nobody is there who could be asked, everything that is missing is said at once. For more, see test/install.php.
 */
return function (array $arguments, $in = null, $out = null): int {
    $in ??= fopen('php://stdin', 'r');
    $out ??= fopen('php://stdout', 'w');
    $say = static fn (string $text = '') => fwrite($out, "$text\n");
    $isAsked = stream_isatty($in);
    $fields = Install::fields();
    $sent = [];
    for ($n = 0; $n < count($arguments); $n++) {
        if (! preg_match('/^--([a-z_-]+)(?:=(.*))?$/s', $arguments[$n], $match)) { $say(t('This is not understood: {word}', ['word' => $arguments[$n]])); return 1; }
        $name = strtr($match[1], '-', '_');
        if ($name === 'help') { $say(Install::help($fields)); return 0; }
        if (! isset($fields[$name]) && ! in_array($name, ['url', 'cron'], true)) { $say(t('There is no “{name}”. “php install.php --help” shows what there is.', ['name' => "--$match[1]"])); return 1; }
        $sent[$name] = $match[2] ?? ($name === 'cron' ? 'yes' : (isset($arguments[$n + 1]) && ! str_starts_with($arguments[$n + 1], '--') ? $arguments[++$n] : ''));
    }
    if (Config::installed()) { $say(t('This network has been set up: {address}', ['address' => (string) Config::get('url')])); return 1; }

    // What this server can do
    Server::prepare();
    $found = Checkup::all('before');
    foreach ($found as $name => [$state, $text, $how]) { if ($state !== 'good') { $say(t((string) Checkups::get($name)->title) . ': ' . $text . ($how === '' ? '' : " $how")); } }
    if (! Checkup::isReady($found)) { $say(t('This server cannot run a network yet.')); return 1; }
    if (($problem = Install::begin()) !== '') { $say($problem); return 1; }

    // The questions: only those without an answer
    $values = $sent + Install::given();
    $address = (string) ($values['url'] ?? '');
    $questions = array_filter($fields, static fn ($field) => $field->required && ! $field->when);
    $hasMade = false;
    if ($isAsked) {
        $say();
        $say(t('Four answers, and your network is there. You can change all of them later.'));
        foreach ($questions as $name => $field) { if (! isset($values[$name])) { $values[$name] = Install::ask($field, $values, $in, $out); } }
        if ($address === '') { $address = (string) Install::ask(new Field('url', ['title' => 'Address of the website', 'help' => 'For example https://example.com', 'default' => Install::guess(), 'required' => true]), $values, $in, $out); }
        // Whoever wants to know more is asked more
        if (count(array_intersect_key($sent, $fields)) < count($questions)) {
            $say();
            $say(t('Everything else has a good answer already. Press Enter to begin, or type “more” to see the rest.'));
            fwrite($out, '> ');
            if (strtolower(trim((string) fgets($in))) === 'more') {
                foreach (array_diff_key($fields, $questions) as $name => $field) { if (! isset($sent[$name]) && $field->applies($values + array_map(static fn ($one) => $one->default, $fields))) { $values[$name] = Install::ask($field, $values, $in, $out); } }
            }
        }
    } else {
        $missing = array_filter(array_diff_key($questions, ['password' => true]) + ['url' => new Field('url', ['title' => 'Address of the website'])], static fn ($name) => ($values[$name] ?? '') === '', ARRAY_FILTER_USE_KEY);
        if ($missing) {
            $say(t('These answers are missing:'));
            foreach ($missing as $name => $field) { $say('  ' . str_pad('--' . strtr($name, '_', '-'), 12) . t((string) $field->title)); }
            $say(t('For example: {command}', ['command' => 'php install.php --name "Garden Friends" --owner "Ada Lovelace" --email ada@example.com --url https://example.com']));
            return 1;
        }
        // Nobody is there to think of a password
        if (($values['password'] ?? '') === '') { $values['password'] = implode('-', str_split(bin2hex(random_bytes(8)), 4)); $hasMade = true; }
    }
    if (! str_contains($address, '://') && $address !== '') { $address = 'https://' . $address; }

    $say();
    $problems = Install::run(array_filter($values, static fn ($value) => $value !== null), $address, static fn (string $step) => $say("✓ $step"));
    if ($problems) {
        foreach ($problems as $name => $problem) { $say(($name === '' ? '' : ($name === 'url' ? '--url' : (isset($fields[$name]) ? t((string) $fields[$name]->title) . " (--$name)" : $name)) . ': ') . $problem); }
        return 1;
    }
    Install::own();
    $wantsCron = isset($values['cron']) ? ! in_array($values['cron'], ['no', '0'], true) : $isAsked && Install::schedule(true) && Install::ask(new Field('cron', ['type' => 'yes', 'title' => 'Shall this server wake the network every five minutes?', 'help' => 'Then letters and planned posts also go out when nobody is there.', 'default' => true]), $values, $in, $out);
    if ($wantsCron && Install::schedule()) { $say('✓ ' . t('This server wakes the network every five minutes')); }
    $say();
    $say(t('Your network is there: {address}', ['address' => $address]));
    if ($hasMade) { $say(t('Your password: {password}', ['password' => $values['password']])); }
    $say(t('This address lets you in once, without the password, until tomorrow:'));
    $say(Account::key('come in', (string) Setting::get('owner'), '/sign-in/link', 86400));
    return 0;
};
