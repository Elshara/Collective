<?php
/**
 * Runs the examples in the comments of all functions in collective/:
 *
 *   php test/words.php              all of them
 *   php test/words.php Text Time    only those in these folders, or files with these names
 *   php test/words.php --part=1/3   the first of three equal parts, so that several can run side by side
 *
 * In a comment, a line with an arrow is a check, "Text::slug('Ä b')  →  'a-b'": what is on the left must return what is on
 * the right. Html is compared as text. Lines that end with a semicolon prepare something. "→  throws" expects an
 * exception with which the program refuses something. Longer tests are in test/words/<folder>/<name>.php and look the same,
 * without the asterisks.
 */
if (PHP_SAPI !== 'cli') { exit; }
error_reporting(E_ALL);
set_error_handler(static function ($level, $message, $file, $line) { if (! (error_reporting() & $level)) { return false; } throw new ErrorException($message, 0, $level, $file, $line); });
$wanted = preg_grep('/^--/', array_slice($argv, 1), PREG_GREP_INVERT);
[$part, $parts] = preg_match('~--part=(\d+)/(\d+)~', implode(' ', $argv), $match) ? [(int) $match[1], max(1, (int) $match[2])] : [1, 1];
if ($parts > 1) { putenv("TEST_PREFIX=unit{$part}_"); }
require __DIR__ . '/network.php';
require dirname(__DIR__) . '/collective/start.php';
require __DIR__ . '/makers.php';
fresh_network();

$root = dirname(__DIR__) . '/collective/';
$checks = $failures = $files = 0;
$without = [];
$names = [];
// Longer tests are in test/words/. Most belong to a function, others tell how several of them work together
foreach ([$root, __DIR__ . '/words/'] as $folder) {
    foreach (new RegexIterator(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS)), '/\.php$/') as $file) {
        $name = substr($file->getPathname(), strlen($folder), -4);
        if (! str_contains($name, '/') || strpos($name, 'Languages/') === 0) { continue; }
        if ($wanted && ! array_filter($wanted, static fn ($part) => strpos($name, "$part/") === 0 || strpos("$name/", "/$part/") !== false || $name === $part)) { continue; }
        $names[$name] = $name;
    }
}
if (! $names) { echo 'There is nothing called ' . implode(' or ', $wanted) . "\n"; exit(1); }
sort($names);
$names = array_values(array_filter($names, static fn ($n) => $n % $parts === $part - 1, ARRAY_FILTER_USE_KEY));
foreach ($names as $name) {
    $source = is_file("$root$name.php") ? file_get_contents("$root$name.php") : '';
    preg_match('@/\*\*(.*?)\*/\s*return (function|static function|fn|static fn)@s', $source, $match);
    $isFunction = (bool) preg_match('/^return (static )?(function|fn)\b/m', $source);
    $lines = $match ? preg_replace('/^ \* ?/m', '', explode("\n", $match[1])) : [];
    $lines = array_map(static fn ($line) => substr($line, 4), array_filter($lines, static fn ($line) => strncmp($line, '    ', 4) === 0));
    if (is_file($more = __DIR__ . "/words/$name.php")) { $lines = array_merge($lines, explode("\n", preg_replace('/^<\?php.*\n/', '', file_get_contents($more)))); }
    $code = ''; $count = 0;
    foreach ($lines as $line) {
        if (preg_match('/^(.*\S)\s+→\s+(.*\S)\s*$/u', $line, $part)) {
            $count++;
            $code .= $part[2] === 'throws' ? "\\words_throws(static fn () => {$part[1]}, " . var_export($part[1], true) . ");\n"
                    : "\\words_same({$part[2]}, {$part[1]}, " . var_export($part[1], true) . ");\n";
        } elseif (preg_match('/[;{}]\s*$/', $line)) { $code .= "$line\n"; }
    }
    if ($isFunction && ! $count) { $without[] = $name; }
    if ($code === '') { continue; }
    $files++;
    Collective\clear();
    try { words_run("namespace Collective;\n$code"); }
    catch (Throwable $e) { $failures++; echo "FAILED $name: " . get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename(dirname($e->getFile())) . '/' . basename($e->getFile()) . ':' . $e->getLine() . "\n" . ($e->getTrace() ? words_trace($e) : ''); }
}
if ($without) { echo count($without) . " without an example: " . implode(', ', $without) . "\n"; }
printf("%d files, %d checks, %d failures in %.1f s\n", $files, $checks, $failures, microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']);
exit($failures ? 1 : 0);

function words_run(string $code): void { eval($code); }

function words_trace(Throwable $e): string {
    $lines = '';
    foreach (array_slice($e->getTrace(), 0, 6) as $frame) { if (isset($frame['file']) && strpos($frame['file'], '/collective/') && ! strpos($frame['file'], 'Folder.php')) { $lines .= '         ' . substr($frame['file'], strpos($frame['file'], '/collective/') + 12) . ':' . $frame['line'] . "\n"; } }
    return $lines;
}

function words_plain($value) {
    if ($value instanceof Stringable) { return (string) $value; }
    return is_array($value) ? array_map('words_plain', $value) : $value;
}

function words_same($expected, $actual, string $what): void {
    global $checks, $failures, $name;
    $checks++;
    $actual = words_plain($actual);
    if ($expected === $actual || is_float($expected) && is_float($actual) && abs($expected - $actual) < 1e-9) { return; }
    $failures++;
    echo "FAILED $name: $what\n         expected: " . var_export($expected, true) . "\n         but got:  " . var_export($actual, true) . "\n";
}

function words_throws(callable $function, string $what): void {
    global $checks, $failures, $name;
    $checks++;
    $why = 'should have thrown an exception';
    // Mistakes in the example itself, or in the program, are no refusal
    try { $function(); } catch (PDOException $e) { $why = 'broke: ' . $e->getMessage(); } catch (Collective\Problem | InvalidArgumentException | LengthException | RuntimeException | ValueError $e) { return; } catch (Throwable $e) { $why = 'broke: ' . get_class($e) . ': ' . $e->getMessage(); }
    $failures++;
    echo "FAILED $name: $what $why\n";
}
