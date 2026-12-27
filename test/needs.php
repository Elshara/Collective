<?php
/**
 * Reads the code itself.
 *
 * Which parts of PHP does the program use, and are all of them named among the checks of a host? Otherwise a network could
 * break on a host where a part is missing, without anybody being told which one.
 *
 * Which names does the program use for what it keeps in an idea for itself, and are all of them reserved? Otherwise a field
 * that somebody has made could have the same name, and one would overwrite the other. For the same reason no field may have
 * the name of something that is counted.
 *
 * Which words in an address does an action take? With "part", a page is told that it stands in a dialog; an action that took it would
 * never get what somebody has chosen.
 *
 *     php test/needs.php           says what is wrong
 *     php test/needs.php --all     lists every function and class that needs a part of PHP, with the files that use it
 */
define('NF_APP_BASE', dirname(__DIR__));
require NF_APP_BASE . '/runtime/bootstrap.php';
require NF_APP_BASE . '/collective/start.php';
use Collective\{Actions, Checkups, Databases, Idea, Kinds, Person};

// These belong to PHP itself
$always = ['core', 'standard', 'date', 'pcre', 'spl', 'json', 'hash', 'random', 'reflection', 'session', 'pdo'];
// These are used where they are there; without them, the same is done another way
$extra = ['tokenizer' => 'finds a mistake in a new version before it counts', 'zend opcache' => 'forgets old files after an update', 'posix' => 'whom files belong to, for the installation in a terminal'];
$named = [];
foreach (Checkups::all() as $word) { foreach ((array) $word->parts as $part) { $named[strtolower($part)] = $word->title; } }
foreach (Databases::all() as $word) { if ($word->part) { $named[strtolower($word->part)] = $word->title; } }

// What the program may write into an idea: its columns, what is reserved, and the fields of the kinds that come with it
$kept = array_flip(array_merge(array_keys(Idea::COLUMNS), Idea::INNER, array_keys(get_class_vars(Person::class))));
foreach (Kinds::all() as $kind) { $kept += (array) $kind->facts['fields'] ?? []; }

$counted = [];
foreach (Kinds::all() as $kind) { foreach (array_intersect(array_keys(array_filter(Collective\Field::all($kind->name), static fn ($field) => ! $field->auto)), Idea::COUNTS) as $name) { $counted[] = "$kind->name: $name"; } }

$found = $free = [];
foreach (require NF_APP_BASE . '/build/files.php' as $file) {
    if (! str_ends_with($file, '.php')) { continue; }
    $tokens = array_values(array_filter(PhpToken::tokenize(file_get_contents(NF_APP_BASE . "/$file")), static fn ($token) => ! $token->is([T_WHITESPACE, T_COMMENT, T_DOC_COMMENT])));
    foreach (str_starts_with($file, 'collective/') ? $tokens : [] as $i => $token) {
        // $idea->name = …   $idea->name[] = …   Idea::keep($idea, 'name', …)
        $is = $token->is(T_VARIABLE) && preg_match('/^\$(idea|person|space|known|made|story|event|chat|copy|answer|sentence|post)$/D', $token->text) && $tokens[$i + 1]->is(T_OBJECT_OPERATOR) && $tokens[$i + 2]->is(T_STRING);
        if ($token->text === 'keep' && $tokens[$i + 1]->text === '(') { for ($n = $i + 1; $tokens[$n]->text !== ')'; $n++) { if ($tokens[$n]->is(T_CONSTANT_ENCAPSED_STRING)) { $free[trim($tokens[$n]->text, "'")][$file] = true; break; } } }
        if (! $is) { continue; }
        for ($n = $i + 3; $tokens[$n]->text === '['; $n++) { for ($deep = 1; $deep; $n++) { $deep += ['[' => 1, ']' => -1][$tokens[$n + 1]->text] ?? 0; } }
        if (in_array($tokens[$n]->text, ['=', '.=', '+=', '??='], true)) { $free[$tokens[$i + 2]->text][$file] = true; }
    }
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
$names = count($free);
$free = array_filter(array_diff_key($free, $kept), static fn ($name) => $name[0] !== '_', ARRAY_FILTER_USE_KEY); // with an underscore, a name cannot be a field
foreach ($free as $name => $files) { echo "“{$name}” is written into ideas, but not reserved in Idea::INNER: ", implode(', ', array_keys($files)), "\n"; }
foreach ($counted as $name) { echo "“{$name}” is a field with the name of something that is counted\n"; }
echo count($found), " parts of PHP are used, $problems of them without a check. $names names are written into ideas, ", count($free), " of them not reserved\n";
$taken = array_filter(Actions::all(), static fn ($action) => array_intersect(['part', '_form'], [...(array) $action->takes, ...array_keys(is_array($action->facts['fields'] ?? null) ? $action->facts['fields'] : [])]));
foreach ($taken as $action) { echo "“{$action->name}” takes something that is called “part”\n"; }
exit($problems || $free || $counted || $taken ? 1 : 0);
