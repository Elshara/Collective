<?php
/**
 * A test in parts that do not depend on each other. Each part runs in a process of its own, all at the same time:
 *
 *     part('browser', function () { is(1 + 1, 2, 'one and one'); });
 *     finish();
 *
 * With --part=NAME, only one of them runs, in this process.
 */
$options = getopt('', ['part:']);
$checks = $failures = 0;
$running = [];

/** Compares what is with what has to be. */
function is(mixed $is, mixed $wanted, string $what): void {
    global $checks, $failures, $options;
    $checks++;
    if ($is !== $wanted) { $failures++; echo "FAILED {$options['part']}: $what\n  is:     ", mb_strimwidth(var_export($is, true), 0, 1500, '…'), "\n  wanted: ", var_export($wanted, true), "\n"; }
}

/** One part of the test. */
function part(string $name, callable $do): void {
    global $options, $running, $failures;
    if (! isset($options['part'])) { $running[] = [proc_open([PHP_BINARY, $_SERVER['SCRIPT_FILENAME'], "--part=$name"], [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes), $pipes[1], $name]; return; }
    if ($options['part'] !== $name) { return; }
    [$before, $begun] = [$failures, microtime(true)];
    try { $do(); } catch (Throwable $e) { $failures++; echo "FAILED $name: {$e->getMessage()} (line {$e->getLine()})\n"; }
    if ($failures === $before) { printf("ok  %-22s %.1f s\n", $name, microtime(true) - $begun); }
}

/** Waits for all parts, and says how it went. */
function finish(): never {
    global $options, $running, $checks, $failures;
    if (isset($options['part'])) { echo "$checks $failures\n"; exit($failures ? 1 : 0); }
    foreach ($running as [$process, $output, $name]) {
        $said = stream_get_contents($output);
        proc_close($process);
        if (! preg_match('/^(.*?)(\d+) (\d+)$/s', $said, $match)) { $match = [1 => "FAILED $name ended early: $said\n", 2 => 0, 3 => 1]; }
        echo $match[1];
        $checks += $match[2];
        $failures += $match[3];
    }
    echo "$checks checks, $failures failures\n";
    exit($failures ? 1 : 0);
}
