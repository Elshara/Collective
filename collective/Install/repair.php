<?php
namespace Collective;

/**
 * Puts something right in a terminal: "php install.php repair --url=https://new.example". Returns 0 if everything has worked.
 *
 *     $out = fopen('php://memory', 'r+');
 *     [Install::repair([], $out), Install::repair(['--colour'], $out), Install::repair(['--password=short'], $out)]  →  [0, 1, 1]
 *     rewind($out); $text = stream_get_contents($out);
 *     [str_contains($text, '--url'), str_contains($text, 'There is no “--colour”'), str_contains($text, 'at least 8 characters')]  →  [true, true, true]
 */
return function (array $arguments, $out): int {
    $say = static fn (string $text = '') => fwrite($out, "$text\n");
    $repairs = array_filter(Repairs::all(), static fn ($repair) => $repair->name !== 'any');
    uasort($repairs, static fn ($a, $b) => $a->order <=> $b->order);
    $options = array_map(static fn ($repair) => array_keys((array) $repair->fields) ?: [(string) $repair->option], $repairs);
    if (! Config::installed()) { $say(t('There is no network yet. Enter: php install.php')); return 1; }
    if (! Database::isUsed()) { Config::override(['installed' => false]); } // its settings cannot be asked
    try { $sent = Terminal::options($arguments, array_merge(['help'], ...array_values($options))); } catch (Problem $problem) { $say($problem->getMessage()); return 1; }
    if (! $sent || array_key_exists('help', $sent)) {
        $say(t('What can be put right:'));
        foreach ($repairs as $name => $repair) { $say(); $say('  php install.php repair ' . implode(' ', array_map(static fn ($option) => '--' . strtr($option, '_', '-') . ($option === 'password' ? '' : '=…'), $options[$name]))); $say('  ' . t((string) $repair->title) . '. ' . t((string) $repair->about)); }
        return 0;
    }
    // First the data: everything else needs them
    foreach (array_intersect_key(['data' => 1, 'address' => 1, 'password' => 1] + $options, $repairs) as $name => $one) {
        $given = array_intersect_key($sent, array_flip($options[$name]));
        if (! $given) { continue; }
        $isMade = $name === 'password' && ! $given['password'];
        if ($isMade) { $given['password'] = Account::invent(); }
        [$said, $problems] = Install::mend($repairs[$name], $given, (string) ($given['url'] ?? ''));
        if ($problems) { foreach ($problems as $problem) { $say($problem); } return 1; }
        $say("✓ $said");
        if ($isMade) { $say(t('Your password: {password}', ['password' => $given['password']])); }
        Config::reload();
    }
    Install::own();
    return 0;
};
