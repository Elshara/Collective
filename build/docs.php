<?php
/**
 * Writes those parts of the documents that the program knows itself, so that nothing has to be described twice:
 *
 *     php build/docs.php            writes them
 *     php build/docs.php --check    only says whether they still say what the program says
 *
 * Such a part stands between the lines <!-- made: hosts --> and <!-- /made -->.
 */
namespace Collective;

if (PHP_SAPI !== 'cli') { exit; }
define('NF_APP_BASE', dirname(__DIR__));
putenv('COLLECTIVE_CONFIG=' . sys_get_temp_dir() . '/there-is-no-network-here/config.php');
require NF_APP_BASE . '/runtime/bootstrap.php';
require NF_APP_BASE . '/collective/start.php';
restore_error_handler();
restore_exception_handler();
Text::language('en');

/** Breaks a text into lines, with the later ones below the first one. */
$lines = static fn (string $text, string $before = ''): string => $before . str_replace("\n", "\n" . str_repeat(' ', strlen($before)), wordwrap($text, 118 - strlen($before))) . "\n";
/** Commands and settings look like what they are. */
$code = static fn (string $text): string => preg_replace(['/(?<=: )((?:sudo|RUN|docker|php|mysql:|DOMAIN=)[^“”]*?)(?= and it |$)/', '/(?<=“)((?:sudo |crontab |docker |[a-z]+_[a-z_]+|[\w.\/-]+\.ini)[^“”]*)(?=”)/', '~(?<=start the network with )(DOMAIN=.*? -d)~i', '~(?<=, )(\*/5 \* \* \* \*)$~', '~(\*/5|(?<= )\*)(?= as | everywhere)~', '/“(`[^`]+`)”/'], ['`$1`', '`$1`', '`$1`', '`$1`', '`$1`', '$1'], $text);
$sorted = static function (array $words): array {
    uasort($words, static fn ($a, $b) => $a->order <=> $b->order);
    return $words;
};

$parts = [
    // What PHP has to bring along
    'needs' => static function () use ($lines, $sorted): string {
        $text = "Without these parts, the network cannot run. Nearly every host has them:\n\n";
        $better = "\nWith these, it can do more. Without one of them, only what belongs to it is switched off:\n\n";
        foreach ($sorted(Checkups::all()) as $check) {
            if (! $check->parts) { continue; }
            $names = implode(', ', array_map(static fn ($name) => "`$name`", (array) $check->parts));
            if ($check->isNeeded) { $text .= $lines(($check->name === 'encryption' ? str_replace(', ', ' or ', $names) : $names) . ': ' . $check->gives, '* '); } else { $better .= $lines("$names: $check->gives", '* '); }
        }
        $text .= $lines('`pdo_sqlite` or `pdo_mysql`: The data is kept in a file on the server, or in a database.', '* ');
        return $text . $better;
    },
    // Where to click
    'hosts' => static function () use ($lines, $code, $sorted): string {
        $asks = ['version' => 'The version of PHP', 'part' => 'A part of PHP that is missing', 'limit' => 'A limit of PHP', 'base' => 'A database', 'address' => 'A subdomain', 'certificate' => 'https', 'cron' => 'Regular work'];
        $values = ['part' => ['name' => 'intl'], 'limit' => ['name' => 'memory_limit', 'value' => '256M'], 'address' => ['address' => 'community.example.com', 'folder' => 'the one with the files.']];
        $text = [];
        foreach ($sorted(Hosts::all()) as $host) {
            $one = '### ' . ($host->name === 'any' ? 'Any other host' : $host->title . ($host->about ? ", $host->about" : '')) . "\n\n";
            foreach ($asks as $ask => $title) {
                if ($host->$ask === null || ($host->name !== 'any' && $host->$ask === Hosts::get('any')->$ask)) { continue; }
                $one .= $lines("**$title:** " . $code(Host::says($ask, ($values[$ask] ?? []) + ['here' => '8.4', 'file' => 'php.ini'], $host)), '* ');
            }
            $text[] = $one;
        }
        return implode("\n", $text);
    },
    // What a web server has to know
    'servers' => static function () use ($lines, $sorted): string {
        $text = [];
        foreach ($sorted(Servers::all()) as $server) {
            if ($server->name === 'any' || $server->like) { continue; }
            $text[] = "### $server->title" . ($server->name === 'apache' ? ' and LiteSpeed' : '') . "\n\n" . ($server->file
                ? $lines("The network writes its rules into the file `$server->file` itself, and changes only its own lines there. The server has to follow them: `mod_rewrite` has to be switched on, and the configuration needs `AllowOverride All` for this folder. On shared hosting, that is nearly always so.")
                : $lines(preg_replace('/: (php .*)$/', ': `$1`', (string) $server->how)) . ($server->can('rules') ? "\n```\n" . rtrim($server->rules()) . "\n```\n" : ''));
        }
        return implode("\n", $text);
    },
    'commands' => static fn (): string => "```\n" . preg_replace('/^.*\n\n/', '', Command::help()) . "\n```\n",
    'reference' => require __DIR__ . '/reference.php',
    'terminal' => static fn (): string => "```\n" . Install::help(Install::fields()) . "\n```\n",
    // What can be put right from outside
    'repairs' => static function () use ($lines, $sorted): string {
        $text = '';
        foreach ($sorted(Repairs::all()) as $repair) { if ($repair->name !== 'any') { $text .= $lines("**$repair->title.** " . t((string) $repair->about), '* '); } }
        return $text;
    },
];

$isChecked = in_array('--check', $argv, true);
$old = $missing = [];
foreach (glob(NF_APP_BASE . '/{docs/*,README}.md', GLOB_BRACE) as $path) {
    $before = (string) file_get_contents($path);
    $after = preg_replace_callback('~(<!-- made: (\w+) -->\n).*?(<!-- /made -->)~s', static fn ($match) => $match[1] . "\n" . $parts[$match[2]]() . "\n" . $match[3], $before);
    if ($after === $before) { continue; }
    $old[] = $name = substr($path, strlen(NF_APP_BASE) + 1);
    if (! $isChecked) { file_put_contents($path, $after); echo "$name has been written\n"; }
}

// Whoever opens the file with the settings has to find each of them in the guide
$guide = (string) file_get_contents(NF_APP_BASE . '/docs/DEPLOY.md');
foreach (require __DIR__ . '/files.php' as $file) {
    if (! str_ends_with($file, '.php') || ! preg_match_all('/\b(?:Collective_)?Config::get\(\'([a-z_]+)(?:\.([a-z_]+))?/', (string) file_get_contents(NF_APP_BASE . "/$file"), $match)) { continue; }
    foreach (array_filter(array_merge($match[1], $match[2])) as $name) { if (! str_contains($guide, "`$name`")) { $missing[$name] = "$name (used in $file)"; } }
}
if ($missing) { echo 'docs/DEPLOY.md does not say what these settings are: ', implode(', ', $missing), "\n"; }
if ($isChecked && $old) { echo 'These documents no longer say what the program says: ', implode(', ', $old), ". Run: php build/docs.php\n"; }
if ($isChecked && ! $old && ! $missing) { echo "The documents say what the program says.\n"; }
exit($missing || ($isChecked && $old) ? 1 : 0);
