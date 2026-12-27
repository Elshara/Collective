<?php
namespace Collective;

/**
 * Does what stands behind "php collective.php", and returns 0 if it has worked. Without anything, somebody who is there can
 * talk with the network.
 *
 *     Setting::set('owner', olivia()->name); Setting::set('edition', 'new'); $out = fopen('php://memory', 'r+'); $in = fopen('php://memory', 'r+');
 *     [Terminal::start(['post', 'Hello'], $in, $out), Terminal::start(['nonsense'], $in, $out), Terminal::start([], $in, $out)]  →  [0, 1, 0]
 *     Find::kind('post')->count()  →  1
 */
return function (array $arguments, $in = null, $out = null, $err = null): int {
    $err ??= $out ?? fopen('php://stderr', 'w');
    $in ??= fopen('php://stdin', 'r');
    $out ??= fopen('php://stdout', 'w');
    if (! Config::installed()) { fwrite($err, t('There is no network yet. Enter: php install.php') . "\n"); return 1; }
    if (\Collective_Settings::isClassic()) { fwrite($err, t('This network uses the edition of 2008, which knows no commands.') . "\n"); return 1; }
    $before = Person::current();
    try {
        Person::current(Terminal::owner());
        if (! $arguments && stream_isatty($in)) { return Terminal::talk($in, $out); }
        return Terminal::answer($arguments, $in, $out, stream_isatty($in), $err) ? 0 : 1;
    } catch (Problem $problem) {
        fwrite($err, $problem->getMessage() . "\n");
        return 1;
    } finally {
        Person::current($before);
    }
};
