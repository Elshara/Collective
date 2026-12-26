<?php
/**
 * Finds out which parts of PHP the program uses, and whether all of them are named among the checks of a host. Otherwise a
 * network could break on a host where a part is missing, without anybody being told which one.
 *
 *     php test/needs.php           says what is wrong
 *     php test/needs.php --all     lists every function and class that needs a part of PHP, with the files that use it
 */
define('NF_APP_BASE', dirname(__DIR__));
require NF_APP_BASE . '/runtime/bootstrap.php';
require NF_APP_BASE . '/collective/start.php';
use Collective\{Checkups, Databases};

// These belong to PHP itself
$always = ['core', 'standard', 'date', 'pcre', 'spl', 'json', 'hash', 'random', 'reflection', 'session', 'pdo'];
// These are used where they are there; without them, the same is done another way
$extra = ['zend opcache' => 'forgets old files after an update', 'posix' => 'whom files belong to, for the installation in a terminal'];
$named = [];
foreach (Checkups::all() as $word) { foreach ((array) $word->parts as $part) { $named[strtolower($part)] = $word->title; } }
foreach (Databases::all() as $word) { if ($word->part) { $named[strtolower($word->part)] = $word->title; } }

$found = [];
foreach (require NF_APP_BASE . '/build/files.php' as $file) {
    if (! str_ends_with($file, '.php')) { continue; }
    $tokens = array_values(array_filter(PhpToken::tokenize(file_get_contents(NF_APP_BASE . "/$file")), static fn ($token) => ! $token->is([T_WHITESPACE, T_COMMENT, T_DOC_COMMENT])));
    foreach ($tokens as $i => $token) {
        if (! $token->is([T_STRING, T_NAME_FULLY_QUALIFIED])) { continue; }
        [$name, $before, $after] = [ltrim($token->text, '\\'), $tokens[$i - 1] ?? null, $tokens[$i + 1] ?? null];
        $is = null;
        if ($after?->text === '(' && ! $before?->is([T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW]) && function_exists($name)) { $is = new ReflectionFunction($name); }
        elseif (($before?->is([T_NEW, T_INSTANCEOF]) || $after?->is(T_DOUBLE_COLON)) && ($token->is(T_NAME_FULLY_QUALIFIED) || str_starts_with($file, 'runtime/')) && (class_exists($name, false) || interface_exists($name, false))) { $is = new ReflectionClass($name); }
        if ($is?->isInternal()) { $found[strtolower((string) $is->getExtensionName())][$name][$file] = true; }
    }
}
ksort($found);
$problems = 0;
foreach ($found as $part => $names) {
    if (in_array($part, $always, true)) { continue; }
    $says = $named[$part] ?? $extra[$part] ?? null;
    if ($says === null || in_array('--all', $argv, true)) {
        echo $part, $says === null ? ': NO CHECK NAMES IT' : ": $says", "\n";
        foreach ($names as $name => $files) { echo "    $name: ", implode(', ', array_slice(array_keys($files), 0, 3)), count($files) > 3 ? ' and ' . (count($files) - 3) . ' more' : '', "\n"; }
    }
    $problems += $says === null ? 1 : 0;
}
echo count($found), " parts of PHP are used, $problems of them without a check\n";
exit($problems ? 1 : 0);
